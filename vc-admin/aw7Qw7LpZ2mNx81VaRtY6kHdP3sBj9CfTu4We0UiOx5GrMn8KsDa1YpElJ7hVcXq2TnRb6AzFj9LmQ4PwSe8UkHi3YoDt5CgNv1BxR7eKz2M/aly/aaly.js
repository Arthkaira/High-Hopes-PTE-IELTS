(function () {
  var config = window.vcAlyDashConfig || null;

  if (!config) {
    return;
  }

  var filtersForm = document.getElementById('vcAlyDashFilters');
  var fromInput = document.getElementById('vcAlyDashFrom');
  var toInput = document.getElementById('vcAlyDashTo');
  var refreshButton = document.getElementById('vcAlyDashRefresh');
  var exportButton = document.getElementById('vcAlyDashExport');
  var rangeLabel = document.getElementById('vcAlyDashRangeLabel');
  var refreshState = document.getElementById('vcAlyDashRefreshState');
  var quickButtons = document.querySelectorAll('.vcAlyDashQuickBtn');
  var isLoading = false;
  var charts = {
    trend: null,
    device: null,
    source: null,
    country: null
  };

  function formatNumber(value) {
    return new Intl.NumberFormat('en-US').format(Number(value || 0));
  }

  function formatDuration(seconds) {
    var whole = Math.max(0, Math.round(Number(seconds || 0)));
    var hours = Math.floor(whole / 3600);
    var minutes = Math.floor((whole % 3600) / 60);
    var secs = whole % 60;

    if (hours > 0) {
      return String(hours).padStart(2, '0') + 'h ' + String(minutes).padStart(2, '0') + 'm';
    }

    if (minutes > 0) {
      return String(minutes).padStart(2, '0') + 'm ' + String(secs).padStart(2, '0') + 's';
    }

    return String(secs).padStart(2, '0') + 's';
  }

  function escapeHtml(value) {
    return String(value || '')
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function setText(id, value) {
    var node = document.getElementById(id);

    if (node) {
      node.textContent = value;
    }
  }

  function buildTableRows(rows, renderer, colspan) {
    if (!rows || !rows.length) {
      return '<tr><td colspan="' + colspan + '"><div class="vcAlyDashEmpty">No data available for this range.</div></td></tr>';
    }

    return rows.map(renderer).join('');
  }

  function buildList(items) {
    if (!items || !items.length) {
      return '<div class="vcAlyDashEmpty">No referral data available for this range.</div>';
    }

    return items.map(function (item) {
      return (
        '<div class="vcAlyDashListItem">' +
          '<div>' +
            '<span class="vcAlyDashListTitle">' + escapeHtml(item.referrer_host || 'Direct') + '</span>' +
            '<span class="vcAlyDashListMeta">' + formatNumber(item.hits) + ' visits</span>' +
          '</div>' +
          '<span class="vcAlyDashPill">' + formatNumber(item.hits) + '</span>' +
        '</div>'
      );
    }).join('');
  }

  function upsertChart(name, canvasId, type, data, options) {
    var canvas = document.getElementById(canvasId);

    if (!canvas || typeof Chart === 'undefined') {
      return;
    }

    if (charts[name]) {
      charts[name].data = data;
      charts[name].options = options;
      charts[name].update();
      return;
    }

    charts[name] = new Chart(canvas.getContext('2d'), {
      type: type,
      data: data,
      options: options
    });
  }

  function renderCharts(payload) {
    var series = payload.series || [];
    var trendLabels = series.map(function (item) { return item.label; });

    upsertChart('trend', 'vcAlyDashTrendChart', 'line', {
      labels: trendLabels,
      datasets: [
        {
          label: 'Pageviews',
          data: series.map(function (item) { return item.pageviews; }),
          borderColor: '#17a2b8',
          backgroundColor: 'rgba(23, 162, 184, 0.12)',
          fill: true,
          tension: 0.34,
          borderWidth: 2
        },
        {
          label: 'Visitors',
          data: series.map(function (item) { return item.visitors; }),
          borderColor: '#007bff',
          backgroundColor: 'rgba(0, 123, 255, 0.08)',
          fill: false,
          tension: 0.34,
          borderWidth: 2
        },
        {
          label: 'Sessions',
          data: series.map(function (item) { return item.sessions; }),
          borderColor: '#28a745',
          backgroundColor: 'rgba(40, 167, 69, 0.08)',
          fill: false,
          tension: 0.34,
          borderWidth: 2
        }
      ]
    }, {
      responsive: true,
      maintainAspectRatio: false,
      interaction: {
        mode: 'index',
        intersect: false
      },
      plugins: {
        legend: {
          position: 'top',
          labels: {
            usePointStyle: true,
            boxWidth: 8,
            color: '#495057'
          }
        }
      },
      scales: {
        x: {
          grid: {
            display: false
          },
          ticks: {
            color: '#6c757d'
          }
        },
        y: {
          beginAtZero: true,
          grid: {
            color: 'rgba(108, 117, 125, 0.12)'
          },
          ticks: {
            color: '#6c757d'
          }
        }
      }
    });

    upsertChart('device', 'vcAlyDashDeviceChart', 'doughnut', {
      labels: (payload.device_split || []).map(function (item) { return item.device_type || 'unknown'; }),
      datasets: [{
        data: (payload.device_split || []).map(function (item) { return item.hits; }),
        backgroundColor: ['#17a2b8', '#007bff', '#28a745', '#ffc107', '#6c757d'],
        borderWidth: 0
      }]
    }, {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            color: '#495057',
            usePointStyle: true,
            boxWidth: 10
          }
        }
      }
    });

    upsertChart('source', 'vcAlyDashSourceChart', 'polarArea', {
      labels: (payload.source_split || []).map(function (item) {
        return (item.traffic_medium || 'direct') + ' / ' + (item.traffic_source || 'Direct');
      }),
      datasets: [{
        data: (payload.source_split || []).map(function (item) { return item.hits; }),
        backgroundColor: [
          'rgba(23, 162, 184, 0.82)',
          'rgba(0, 123, 255, 0.82)',
          'rgba(40, 167, 69, 0.82)',
          'rgba(255, 193, 7, 0.82)',
          'rgba(220, 53, 69, 0.82)',
          'rgba(108, 117, 125, 0.82)'
        ],
        borderWidth: 0
      }]
    }, {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          position: 'bottom',
          labels: {
            color: '#495057',
            usePointStyle: true,
            boxWidth: 10
          }
        }
      },
      scales: {
        r: {
          grid: {
            color: 'rgba(108, 117, 125, 0.12)'
          },
          ticks: {
            backdropColor: 'transparent',
            color: '#6c757d'
          }
        }
      }
    });

    upsertChart('country', 'vcAlyDashCountryChart', 'bar', {
      labels: (payload.country_split || []).map(function (item) { return item.country_name || 'Unknown'; }),
      datasets: [{
        label: 'Visits',
        data: (payload.country_split || []).map(function (item) { return item.hits; }),
        backgroundColor: ['#007bff', '#17a2b8', '#28a745', '#ffc107', '#dc3545', '#6c757d', '#20c997'],
        borderRadius: 4,
        borderSkipped: false
      }]
    }, {
      responsive: true,
      maintainAspectRatio: false,
      plugins: {
        legend: {
          display: false
        }
      },
      scales: {
        x: {
          grid: {
            display: false
          },
          ticks: {
            color: '#6c757d'
          }
        },
        y: {
          beginAtZero: true,
          grid: {
            color: 'rgba(108, 117, 125, 0.12)'
          },
          ticks: {
            color: '#6c757d'
          }
        }
      }
    });
  }

  function renderTables(payload) {
    document.getElementById('vcAlyDashTopPages').innerHTML = buildTableRows(payload.top_pages, function (item) {
      return (
        '<tr>' +
          '<td>' +
            '<span class="vcAlyDashTableMain">' + escapeHtml(item.page_title || item.page_path || '/') + '</span>' +
            '<span class="vcAlyDashTableSub">' + escapeHtml(item.page_path || '/') + '</span>' +
          '</td>' +
          '<td>' + formatNumber(item.views) + '</td>' +
          '<td>' + formatNumber(item.visitors) + '</td>' +
          '<td>' + formatDuration(item.avg_duration) + '</td>' +
        '</tr>'
      );
    }, 4);

    document.getElementById('vcAlyDashLiveSessions').innerHTML = buildTableRows(payload.live_sessions, function (item) {
      return (
        '<tr>' +
          '<td>' +
            '<span class="vcAlyDashTableMain">' + escapeHtml(item.page_title || item.page_path || '/') + '</span>' +
            '<span class="vcAlyDashTableSub">' + escapeHtml(item.page_path || '/') + '</span>' +
          '</td>' +
          '<td>' + escapeHtml(item.country_name || 'Unknown') + '</td>' +
          '<td><span class="vcAlyDashPill">' + escapeHtml(item.device_type || 'desktop') + '</span></td>' +
          '<td>' + escapeHtml(item.traffic_source || 'Direct') + '</td>' +
          '<td>' + escapeHtml(item.last_seen_at || '--') + '</td>' +
        '</tr>'
      );
    }, 5);

    document.getElementById('vcAlyDashJourneys').innerHTML = buildTableRows(payload.journeys, function (item) {
      return (
        '<tr>' +
          '<td>' +
            '<span class="vcAlyDashTableMain">' + escapeHtml(item.session_id || '--') + '</span>' +
            '<span class="vcAlyDashTableSub">' + escapeHtml((item.country_name || 'Unknown') + ' / ' + (item.device_type || 'desktop')) + '</span>' +
          '</td>' +
          '<td><span class="vcAlyDashTableSub">' + escapeHtml(item.journey || '--') + '</span></td>' +
          '<td>' + formatNumber(item.pages) + '</td>' +
          '<td>' + formatDuration(item.duration_seconds) + '</td>' +
          '<td>' + escapeHtml(item.last_seen_at || '--') + '</td>' +
        '</tr>'
      );
    }, 5);

    document.getElementById('vcAlyDashReferrers').innerHTML = buildList(payload.top_referrers || []);
  }

  function renderSummary(payload) {
    var summary = payload.summary || {};

    setText('vcAlyDashKpiPageviews', formatNumber(summary.pageviews));
    setText('vcAlyDashKpiVisitors', formatNumber(summary.visitors));
    setText('vcAlyDashKpiSessions', formatNumber(summary.sessions));
    setText('vcAlyDashKpiLive', formatNumber(summary.live_sessions));
    setText('vcAlyDashKpiAvgDuration', formatDuration(summary.avg_duration));
    setText('vcAlyDashKpiBounce', Number(summary.bounce_rate || 0).toFixed(1) + '%');
    setText('vcAlyDashRangeLabel', payload.range ? payload.range.label : '--');
  }

  function loadDashboard() {
    if (isLoading || !window.fetch) {
      return;
    }

    isLoading = true;
    var from = fromInput.value;
    var to = toInput.value;
    var url = config.dataUrl + '?from=' + encodeURIComponent(from) + '&to=' + encodeURIComponent(to) + '&_ts=' + Date.now();

    setText('vcAlyDashRefreshState', 'Loading analytics...');

    window.fetch(url, {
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
          throw new Error('Invalid analytics response');
        }

        renderSummary(result.data);
        renderCharts(result.data);
        renderTables(result.data);
        setText('vcAlyDashRefreshState', 'Updated ' + new Date(result.data.generated_at || Date.now()).toLocaleString());
        isLoading = false;
      })
      .catch(function () {
        setText('vcAlyDashRefreshState', 'Analytics refresh failed. Try again.');
        isLoading = false;
      });
  }

  function setRangeFromDays(days) {
    function formatDate(date) {
      var year = date.getFullYear();
      var month = String(date.getMonth() + 1).padStart(2, '0');
      var day = String(date.getDate()).padStart(2, '0');

      return year + '-' + month + '-' + day;
    }

    var end = new Date();
    var start = new Date();

    start.setDate(end.getDate() - (days - 1));

    fromInput.value = formatDate(start);
    toInput.value = formatDate(end);
  }

  filtersForm.addEventListener('submit', function (event) {
    event.preventDefault();
    loadDashboard();
  });

  refreshButton.addEventListener('click', function () {
    loadDashboard();
  });

  exportButton.addEventListener('click', function () {
    var exportUrl = config.exportUrl + '?from=' + encodeURIComponent(fromInput.value) + '&to=' + encodeURIComponent(toInput.value) + '&export=csv';
    window.location.href = exportUrl;
  });

  Array.prototype.forEach.call(quickButtons, function (button) {
    button.addEventListener('click', function () {
      setRangeFromDays(Number(button.getAttribute('data-range-days') || 30));
      loadDashboard();
    });
  });

  window.setInterval(function () {
    if (document.visibilityState === 'visible') {
      loadDashboard();
    }
  }, config.refreshMs || 60000);

  loadDashboard();
})();
