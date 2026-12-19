(function () {
  var config = window.vcAlyLiveConfig || null;

  if (!config || !window.fetch) {
    return;
  }

  var canvas = document.getElementById('vcAlyLiveCanvas');
  var tooltip = document.getElementById('vcAlyLiveTooltip');
  var locationList = document.getElementById('vcAlyLiveLocationList');
  var sessionFeed = document.getElementById('vcAlyLiveSessionFeed');
  var sourceList = document.getElementById('vcAlyLiveSourceList');
  var pageList = document.getElementById('vcAlyLivePageList');
  var searchInput = document.getElementById('vcAlyLiveSearchInput');
  var clearFocusButton = document.getElementById('vcAlyLiveClearFocus');
  var orbitToggleButton = document.getElementById('vcAlyLiveToggleOrbit');
  var resetButton = document.getElementById('vcAlyLiveResetView');
  var refreshState = document.getElementById('vcAlyLiveRefreshState');
  var stageBadge = document.getElementById('vcAlyLiveStageBadge');

  if (!canvas || !tooltip || !locationList || !sessionFeed || !sourceList || !pageList || !searchInput || !clearFocusButton || !orbitToggleButton || !resetButton || !refreshState || !stageBadge) {
    return;
  }

  var context = canvas.getContext('2d');

  if (!context) {
    return;
  }
  var state = {
    data: null,
    locations: [],
    sessions: [],
    selectedLocation: '',
    hoveredLocation: '',
    searchTerm: '',
    autoOrbit: true,
    zoom: 1,
    rotationLon: -0.85,
    rotationLat: -0.22,
    velocityLon: 0.0022,
    velocityLat: 0,
    isDragging: false,
    renderedLocations: [],
    stars: [],
    loading: false,
    lastFrameAt: 0,
    lastPointerX: 0,
    lastPointerY: 0,
    dragMoved: false,
    dragVelocityX: 0,
    dragVelocityY: 0,
    canvasFontFamily: 'inherit',
    landPoints: [],
    landReady: false
  };

  function formatNumber(value) {
    return new Intl.NumberFormat('en-US').format(Number(value || 0));
  }

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function formatRelativeDate(dateString) {
    var safeDateString = String(dateString || '').replace(' ', 'T');
    var timestamp = Date.parse(safeDateString);

    if (!timestamp) {
      return '--';
    }

    var seconds = Math.max(0, Math.round((Date.now() - timestamp) / 1000));

    if (seconds < 60) {
      return seconds + ' sec ago';
    }

    if (seconds < 3600) {
      return Math.floor(seconds / 60) + ' min ago';
    }

    return Math.floor(seconds / 3600) + ' hr ago';
  }

  function setText(id, value) {
    var node = document.getElementById(id);

    if (node) {
      node.textContent = value;
    }
  }

  function resizeCanvas() {
    var rect = canvas.getBoundingClientRect();
    var pixelRatio = window.devicePixelRatio || 1;
    var bodyStyles = window.getComputedStyle(document.body);

    canvas.width = Math.max(1, Math.round(rect.width * pixelRatio));
    canvas.height = Math.max(1, Math.round(rect.height * pixelRatio));
    context.setTransform(pixelRatio, 0, 0, pixelRatio, 0, 0);
    state.canvasFontFamily = bodyStyles && bodyStyles.fontFamily ? bodyStyles.fontFamily : 'sans-serif';

    state.stars = [];
    for (var index = 0; index < 42; index += 1) {
      state.stars.push({
        x: Math.random() * rect.width,
        y: Math.random() * rect.height,
        size: Math.random() * 1.6 + 0.2,
        opacity: Math.random() * 0.24 + 0.04
      });
    }
  }

  function clamp(value, min, max) {
    return Math.max(min, Math.min(max, value));
  }

  function projectPoint(lat, lng, radius, centerX, centerY) {
    var rad = Math.PI / 180;
    var lambda = (lng * rad) + state.rotationLon;
    var phi = lat * rad;
    var x = Math.cos(phi) * Math.sin(lambda);
    var y = Math.sin(phi);
    var z = Math.cos(phi) * Math.cos(lambda);
    var y2 = (y * Math.cos(state.rotationLat)) - (z * Math.sin(state.rotationLat));
    var z2 = (y * Math.sin(state.rotationLat)) + (z * Math.cos(state.rotationLat));

    return {
      x: centerX + (x * radius),
      y: centerY - (y2 * radius),
      depth: z2,
      visible: z2 > 0
    };
  }

  function drawStars(width, height) {
    state.stars.forEach(function (star) {
      context.beginPath();
      context.fillStyle = 'rgba(23, 162, 184, ' + star.opacity + ')';
      context.arc(star.x, star.y, star.size, 0, Math.PI * 2);
      context.fill();
    });
  }

  function loadLandPoints() {
    if (!window.Image) {
      return;
    }

    var urls = [];

    if (config.mapUrl) {
      urls.push(config.mapUrl);
    }
    if (config.mapFallbackUrl) {
      urls.push(config.mapFallbackUrl);
    }
    if (config.mapFallbackUrl2) {
      urls.push(config.mapFallbackUrl2);
    }

    function extractPoints(image) {
      var tempCanvas = document.createElement('canvas');
      var tempContext = tempCanvas.getContext('2d');

      if (!tempContext) {
        return [];
      }

      tempCanvas.width = image.width;
      tempCanvas.height = image.height;
      tempContext.drawImage(image, 0, 0);

      var imageData = tempContext.getImageData(0, 0, image.width, image.height).data;
      var sampleStep = Math.max(2, Math.round(image.width / 520));
      var points = [];

      for (var y = 0; y < image.height; y += sampleStep) {
        for (var x = 0; x < image.width; x += sampleStep) {
          var pixelIndex = ((y * image.width) + x) * 4;
          var alpha = imageData[pixelIndex + 3];
          var brightness = (imageData[pixelIndex] + imageData[pixelIndex + 1] + imageData[pixelIndex + 2]) / 3;

          if (alpha < 3 || brightness < 70) {
            continue;
          }

          points.push({
            lat: 90 - ((y / image.height) * 180),
            lng: ((x / image.width) * 360) - 180
          });
        }
      }

      return points;
    }

    function tryLoad(urlIndex) {
      if (urlIndex >= urls.length) {
        state.landPoints = [];
        state.landReady = false;
        return;
      }

      var image = new Image();

      image.onload = function () {
        var points = extractPoints(image);

        if (!points.length) {
          tryLoad(urlIndex + 1);
          return;
        }

        state.landPoints = points;
        state.landReady = true;
      };

      image.onerror = function () {
        tryLoad(urlIndex + 1);
      };

      image.src = urls[urlIndex];
    }

    tryLoad(0);
  }

  function drawSphere(width, height, centerX, centerY, radius) {
    var atmosphere = context.createRadialGradient(centerX, centerY, radius * 0.24, centerX, centerY, radius * 1.18);
    atmosphere.addColorStop(0, 'rgba(23, 162, 184, 0.12)');
    atmosphere.addColorStop(0.7, 'rgba(23, 162, 184, 0.04)');
    atmosphere.addColorStop(1, 'rgba(23, 162, 184, 0)');

    context.fillStyle = atmosphere;
    context.beginPath();
    context.arc(centerX, centerY, radius * 1.16, 0, Math.PI * 2);
    context.fill();

    var sphere = context.createRadialGradient(centerX - (radius * 0.28), centerY - (radius * 0.36), radius * 0.14, centerX, centerY, radius);
    sphere.addColorStop(0, 'rgba(255, 255, 255, 0.98)');
    sphere.addColorStop(0.38, 'rgba(222, 244, 248, 0.94)');
    sphere.addColorStop(1, 'rgba(191, 229, 239, 0.98)');

    context.fillStyle = sphere;
    context.beginPath();
    context.arc(centerX, centerY, radius, 0, Math.PI * 2);
    context.fill();

    context.strokeStyle = 'rgba(23, 162, 184, 0.18)';
    context.lineWidth = 1.4;
    context.beginPath();
    context.arc(centerX, centerY, radius, 0, Math.PI * 2);
    context.stroke();

    context.beginPath();
    context.strokeStyle = 'rgba(108, 117, 125, 0.08)';
    context.ellipse(centerX, centerY + (radius * 1.05), radius * 0.85, radius * 0.18, 0, 0, Math.PI * 2);
    context.stroke();
  }

  function drawLandMass(centerX, centerY, radius) {
    if (!state.landReady || !state.landPoints.length) {
      return;
    }

    state.landPoints.forEach(function (point) {
      var projected = projectPoint(point.lat, point.lng, radius, centerX, centerY);

      if (!projected.visible) {
        return;
      }

      var size = projected.depth > 0.55 ? 3.2 : 2.2;

      context.fillStyle = projected.depth > 0.55 ? 'rgba(12, 132, 152, 0.96)' : 'rgba(12, 132, 152, 0.68)';
      context.fillRect(projected.x - (size * 0.5), projected.y - (size * 0.5), size, size);
    });
  }

  function drawGeoLine(points, strokeStyle, lineWidth) {
    var started = false;

    context.beginPath();
    context.strokeStyle = strokeStyle;
    context.lineWidth = lineWidth;

    points.forEach(function (point) {
      if (point.visible) {
        if (!started) {
          context.moveTo(point.x, point.y);
          started = true;
        } else {
          context.lineTo(point.x, point.y);
        }
      } else if (started) {
        context.stroke();
        context.beginPath();
        context.strokeStyle = strokeStyle;
        context.lineWidth = lineWidth;
        started = false;
      }
    });

    if (started) {
      context.stroke();
    }
  }

  function drawGrid(centerX, centerY, radius) {
    var latitudes = [-60, -30, 0, 30, 60];
    var longitudes = [-150, -120, -90, -60, -30, 0, 30, 60, 90, 120, 150];

    latitudes.forEach(function (latitude) {
      var points = [];
      for (var lng = -180; lng <= 180; lng += 5) {
        points.push(projectPoint(latitude, lng, radius, centerX, centerY));
      }

      drawGeoLine(points, 'rgba(23, 162, 184, 0.05)', 1);
    });

    longitudes.forEach(function (longitude) {
      var points = [];
      for (var lat = -90; lat <= 90; lat += 4) {
        points.push(projectPoint(lat, longitude, radius, centerX, centerY));
      }

      drawGeoLine(points, 'rgba(108, 117, 125, 0.03)', 1);
    });
  }

  function getFilteredLocations() {
    var query = state.searchTerm.trim().toLowerCase();

    if (!query) {
      return state.locations.slice();
    }

    return state.locations.filter(function (location) {
      var countryName = String(location.country_name || '').toLowerCase();
      var countryCode = String(location.country_code || '').toLowerCase();

      return countryName.indexOf(query) !== -1 || countryCode.indexOf(query) !== -1;
    });
  }

  function getFocusedSessions() {
    if (!state.selectedLocation) {
      return state.sessions.slice(0, 12);
    }

    return state.sessions.filter(function (session) {
      return (session.country_code || session.country_name) === state.selectedLocation;
    }).slice(0, 12);
  }

  function renderTooltip(location) {
    if (!location) {
      tooltip.hidden = true;
      tooltip.innerHTML = '';
      return;
    }

    tooltip.hidden = false;
    tooltip.style.left = location.x + 'px';
    tooltip.style.top = location.y + 'px';
    tooltip.innerHTML =
      '<span class="vcAlyLiveTooltipTitle">' + escapeHtml(location.country_name || 'Unknown') + '</span>' +
      '<span class="vcAlyLiveTooltipMeta">' + formatNumber(location.count) + ' live sessions<br>' + escapeHtml(location.top_page || '/') + '</span>';
  }

  function drawLocations(centerX, centerY, radius, timestamp) {
    var filteredLocations = getFilteredLocations();
    var selectedKey = state.selectedLocation;

    state.renderedLocations = [];

    filteredLocations.forEach(function (location, index) {
      if (location.lat === null || location.lng === null || typeof location.lat === 'undefined' || typeof location.lng === 'undefined') {
        return;
      }

      var projected = projectPoint(Number(location.lat), Number(location.lng), radius, centerX, centerY);

      if (!projected.visible) {
        return;
      }

      var intensity = Math.min(1, 0.28 + (Number(location.count || 0) / 10));
      var size = 3.8 + Math.min(Number(location.count || 0), 10) * 0.55;
      var pulse = (Math.sin((timestamp * 0.003) + index) + 1) / 2;
      var isSelected = selectedKey && selectedKey === (location.country_code || location.country_name);
      var isHovered = state.hoveredLocation && state.hoveredLocation === (location.country_code || location.country_name);

      context.beginPath();
      context.strokeStyle = 'rgba(23, 162, 184, ' + (0.16 + (pulse * 0.22 * intensity)) + ')';
      context.lineWidth = isSelected ? 3 : 2;
      context.arc(projected.x, projected.y, size + 4 + (pulse * 9), 0, Math.PI * 2);
      context.stroke();

      context.beginPath();
      context.fillStyle = isSelected || isHovered ? '#007bff' : 'rgba(23, 162, 184, 0.94)';
      context.shadowBlur = isSelected || isHovered ? 12 : 8;
      context.shadowColor = 'rgba(23, 162, 184, 0.28)';
      context.arc(projected.x, projected.y, isSelected ? size + 1.4 : size, 0, Math.PI * 2);
      context.fill();
      context.shadowBlur = 0;

      state.renderedLocations.push({
        key: location.country_code || location.country_name,
        country_name: location.country_name,
        count: location.count,
        top_page: location.top_page,
        x: projected.x,
        y: projected.y,
        radius: size + 10
      });

      if (isSelected || isHovered) {
        context.beginPath();
        context.strokeStyle = 'rgba(108, 117, 125, 0.42)';
        context.lineWidth = 1;
        context.moveTo(projected.x, projected.y);
        context.lineTo(projected.x + 34, projected.y - 28);
        context.stroke();

        context.fillStyle = '#343a40';
        context.font = '600 12px ' + state.canvasFontFamily;
        context.fillText(location.country_name || 'Unknown', projected.x + 40, projected.y - 30);
      }
    });
  }

  function drawScene(timestamp) {
    var rect = canvas.getBoundingClientRect();
    var width = rect.width;
    var height = rect.height;
    var centerX = width * 0.5;
    var centerY = height * 0.54;
    var radius = Math.min(width * 0.33, height * 0.4) * state.zoom;

    context.clearRect(0, 0, width, height);
    drawStars(width, height);
    drawSphere(width, height, centerX, centerY, radius);
    drawGrid(centerX, centerY, radius);
    drawLandMass(centerX, centerY, radius);
    drawLocations(centerX, centerY, radius, timestamp);

    var hoveredPoint = null;
    if (state.hoveredLocation) {
      for (var index = 0; index < state.renderedLocations.length; index += 1) {
        if (state.renderedLocations[index].key === state.hoveredLocation) {
          hoveredPoint = state.renderedLocations[index];
          break;
        }
      }
    } else if (state.selectedLocation) {
      for (var selectedIndex = 0; selectedIndex < state.renderedLocations.length; selectedIndex += 1) {
        if (state.renderedLocations[selectedIndex].key === state.selectedLocation) {
          hoveredPoint = state.renderedLocations[selectedIndex];
          break;
        }
      }
    }

    renderTooltip(hoveredPoint);
  }

  function renderSummary(data) {
    var summary = data.summary || {};

    setText('vcAlyLiveSummarySessions', formatNumber(summary.live_sessions || 0));
    setText('vcAlyLiveSummaryCountries', formatNumber(summary.active_countries || 0));
    setText('vcAlyLiveSummaryPages', formatNumber(summary.active_pages || 0));
    setText('vcAlyLiveSummaryMobile', Number(summary.mobile_share || 0).toFixed(1) + '%');
    setText('vcAlyLiveSummaryLocation', summary.top_location || '--');
    setText('vcAlyLiveSummarySource', summary.top_source || '--');
    setText('vcAlyLiveStageBadge', 'Live locations: ' + formatNumber(summary.active_countries || 0));
  }

  function renderLocationList() {
    var filteredLocations = getFilteredLocations();

    if (!filteredLocations.length) {
      locationList.innerHTML = '<div class="vcAlyLiveEmpty">No live locations match the current filter.</div>';
      return;
    }

    locationList.innerHTML = filteredLocations.map(function (location) {
      var locationKey = location.country_code || location.country_name;
      var activeClass = state.selectedLocation === locationKey ? ' is-active' : '';
      return (
        '<button type="button" class="vcAlyLiveLocationCard' + activeClass + '" data-location-key="' + escapeHtml(locationKey) + '">' +
          '<span class="vcAlyLiveLocationRow">' +
            '<span>' +
              '<span class="vcAlyLiveLocationName">' + escapeHtml(location.country_name || 'Unknown') + '</span>' +
              '<span class="vcAlyLiveLocationMeta">Desktop ' + formatNumber(location.desktop || 0) + ' | Mobile ' + formatNumber((location.mobile || 0) + (location.tablet || 0)) + '<br>Latest page ' + escapeHtml(location.top_page || '/') + '</span>' +
            '</span>' +
            '<span class="vcAlyLiveLocationCount">' + formatNumber(location.count || 0) + '</span>' +
          '</span>' +
        '</button>'
      );
    }).join('');
  }

  function renderSessionFeed() {
    var sessions = getFocusedSessions();

    if (!sessions.length) {
      sessionFeed.innerHTML = '<div class="vcAlyLiveEmpty">No live session feed available for the selected focus.</div>';
      return;
    }

    sessionFeed.innerHTML = sessions.map(function (session) {
      return (
        '<article class="vcAlyLiveSessionCard">' +
          '<div class="vcAlyLiveSessionCardInner">' +
            '<span class="vcAlyLiveSessionRow">' +
              '<span>' +
                '<span class="vcAlyLiveSessionPage">' + escapeHtml(session.page_title || session.page_path || '/') + '</span>' +
                '<span class="vcAlyLiveSessionMeta">' + escapeHtml(session.page_path || '/') + '<br>' + escapeHtml(session.country_name || 'Unknown') + ' | ' + escapeHtml(session.traffic_source || 'Direct') + ' | ' + escapeHtml(session.browser_name || 'Browser') + '</span>' +
              '</span>' +
              '<span class="vcAlyLiveDevicePill">' + escapeHtml(session.device_type || 'desktop') + '</span>' +
            '</span>' +
            '<span class="vcAlyLiveSessionMeta">Seen ' + escapeHtml(formatRelativeDate(session.last_seen_at)) + ' | ' + escapeHtml(String(Math.round(Number(session.duration_seconds || 0))) + ' sec engaged') + '</span>' +
          '</div>' +
        '</article>'
      );
    }).join('');
  }

  function renderMetricList(element, items) {
    if (!items.length) {
      element.innerHTML = '<div class="vcAlyLiveEmpty">No live metric available yet.</div>';
      return;
    }

    var maxCount = items[0].count || 1;

    element.innerHTML = items.map(function (item) {
      var width = Math.max(6, Math.round((Number(item.count || 0) / maxCount) * 100));
      return (
        '<article class="vcAlyLiveMetricCard">' +
          '<span class="vcAlyLiveMetricRow">' +
            '<span>' +
              '<span class="vcAlyLiveMetricLabel">' + escapeHtml(item.label || '--') + '</span>' +
              '<span class="vcAlyLiveMetricMeta">' + formatNumber(item.count || 0) + ' live sessions</span>' +
            '</span>' +
            '<span class="vcAlyLiveMetricPill">' + formatNumber(item.count || 0) + '</span>' +
          '</span>' +
          '<div class="vcAlyLiveMetricBar"><span style="width:' + width + '%"></span></div>' +
        '</article>'
      );
    }).join('');
  }

  function renderAll() {
    if (!state.data) {
      return;
    }

    renderSummary(state.data);
    renderLocationList();
    renderSessionFeed();
    renderMetricList(sourceList, state.data.top_sources || []);
    renderMetricList(pageList, state.data.top_pages || []);
  }

  function findHoveredLocation(clientX, clientY) {
    var rect = canvas.getBoundingClientRect();
    var x = clientX - rect.left;
    var y = clientY - rect.top;
    var hovered = '';

    for (var index = state.renderedLocations.length - 1; index >= 0; index -= 1) {
      var point = state.renderedLocations[index];
      var distance = Math.hypot(point.x - x, point.y - y);

      if (distance <= point.radius) {
        hovered = point.key;
        break;
      }
    }

    state.hoveredLocation = hovered;
  }

  function loadLiveData() {
    if (state.loading) {
      return;
    }

    state.loading = true;
    setText('vcAlyLiveRefreshState', 'Refreshing live stream...');

    window.fetch(config.dataUrl + '?_ts=' + Date.now(), {
      credentials: 'same-origin'
    })
      .then(function (response) {
        if (!response.ok) {
          throw new Error('Request failed');
        }

        return response.json();
      })
      .then(function (result) {
        if (!result || !result.ok || !result.data) {
          throw new Error('Invalid response');
        }

        state.data = result.data;
        state.locations = result.data.locations || [];
        state.sessions = result.data.sessions || [];

        if (state.selectedLocation) {
          var stillExists = state.locations.some(function (location) {
            return (location.country_code || location.country_name) === state.selectedLocation;
          });

          if (!stillExists) {
            state.selectedLocation = '';
          }
        }

        renderAll();
        setText('vcAlyLiveRefreshState', 'Live stream updated ' + new Date(result.data.generated_at || Date.now()).toLocaleTimeString());
        state.loading = false;
      })
      .catch(function () {
        setText('vcAlyLiveRefreshState', 'Live stream unavailable. Retrying...');
        state.loading = false;
      });
  }

  function animationFrame(timestamp) {
    var delta = state.lastFrameAt ? (timestamp - state.lastFrameAt) : 16;
    state.lastFrameAt = timestamp;

    if (!state.isDragging) {
      if (state.autoOrbit) {
        state.rotationLon += delta * 0.00022;
      }

      state.rotationLon += state.velocityLon;
      state.rotationLat += state.velocityLat;
      state.velocityLon *= 0.98;
      state.velocityLat *= 0.98;
    }

    state.rotationLat = clamp(state.rotationLat, -1.05, 1.05);
    state.zoom = clamp(state.zoom, 0.82, 1.28);

    drawScene(timestamp);
    window.requestAnimationFrame(animationFrame);
  }

  canvas.addEventListener('pointerdown', function (event) {
    state.isDragging = true;
    state.autoOrbit = false;
    canvas.classList.add('is-dragging');
    state.lastPointerX = event.clientX;
    state.lastPointerY = event.clientY;
    state.dragMoved = false;
    state.dragVelocityX = 0;
    state.dragVelocityY = 0;
  });

  window.addEventListener('pointermove', function (event) {
    if (state.isDragging) {
      var deltaX = event.clientX - state.lastPointerX;
      var deltaY = event.clientY - state.lastPointerY;

      if (Math.abs(deltaX) > 1 || Math.abs(deltaY) > 1) {
        state.dragMoved = true;
      }

      state.rotationLon += deltaX * 0.006;
      state.rotationLat += deltaY * 0.004;
      state.dragVelocityX = deltaX * 0.00022;
      state.dragVelocityY = deltaY * 0.00016;
      state.lastPointerX = event.clientX;
      state.lastPointerY = event.clientY;
      return;
    }

    findHoveredLocation(event.clientX, event.clientY);
  });

  window.addEventListener('pointerup', function () {
    if (!state.isDragging) {
      return;
    }

    state.isDragging = false;
    canvas.classList.remove('is-dragging');
    state.velocityLon = state.dragVelocityX;
    state.velocityLat = state.dragVelocityY;
  });

  canvas.addEventListener('wheel', function (event) {
    event.preventDefault();
    state.zoom += event.deltaY < 0 ? 0.05 : -0.05;
  }, { passive: false });

  canvas.addEventListener('dblclick', function () {
    state.rotationLon = -0.85;
    state.rotationLat = -0.22;
    state.zoom = 1;
    state.velocityLon = 0.0022;
    state.velocityLat = 0;
  });

  canvas.addEventListener('click', function () {
    if (state.dragMoved) {
      return;
    }

    if (state.hoveredLocation) {
      state.selectedLocation = state.hoveredLocation;
      renderAll();
    }
  });

  locationList.addEventListener('click', function (event) {
    var card = event.target.closest('.vcAlyLiveLocationCard');

    if (!card) {
      return;
    }

    var locationKey = card.getAttribute('data-location-key') || '';
    state.selectedLocation = state.selectedLocation === locationKey ? '' : locationKey;
    renderAll();
  });

  searchInput.addEventListener('input', function () {
    state.searchTerm = searchInput.value || '';
    renderAll();
  });

  clearFocusButton.addEventListener('click', function () {
    state.selectedLocation = '';
    state.searchTerm = '';
    searchInput.value = '';
    renderAll();
  });

  orbitToggleButton.addEventListener('click', function () {
    state.autoOrbit = !state.autoOrbit;
    orbitToggleButton.textContent = state.autoOrbit ? 'Pause orbit' : 'Resume orbit';
  });

  resetButton.addEventListener('click', function () {
    state.selectedLocation = '';
    state.hoveredLocation = '';
    state.rotationLon = -0.85;
    state.rotationLat = -0.22;
    state.zoom = 1;
    state.velocityLon = 0.0022;
    state.velocityLat = 0;
    renderAll();
  });

  window.addEventListener('resize', resizeCanvas);

  resizeCanvas();
  loadLandPoints();
  loadLiveData();
  window.setInterval(function () {
    if (document.visibilityState === 'visible') {
      loadLiveData();
    }
  }, config.refreshMs || 10000);
  window.requestAnimationFrame(animationFrame);
})();
