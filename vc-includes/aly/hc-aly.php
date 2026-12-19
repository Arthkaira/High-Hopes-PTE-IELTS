<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/aly-lib.php';

$vcAlyConfig = array(
    'endpoint' => '/vc-db/vc-aly-collect',
    'siteUrl' => SITE_URL,
    'cookieSecure' => (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off'),
    'sessionTtlMs' => 30 * 60 * 1000,
    'heartbeatMs' => 15000,
);
?>
<script>
  (function () {
    var config = <?php echo json_encode($vcAlyConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;

    if (!config || !config.endpoint || !window.JSON) {
      return;
    }

    var storageKeys = {
      visitor: 'vcAlyVisitorId',
      session: 'vcAlySessionState'
    };
    var pageStartAt = Date.now();
    var visibleSince = document.visibilityState === 'hidden' ? 0 : Date.now();
    var accumulatedVisibleMs = 0;
    var heartbeatTimer = null;
    var pageViewSent = false;

    function safeStorage(method, key, value) {
      try {
        if (!window.localStorage) {
          return null;
        }

        if (method === 'get') {
          return window.localStorage.getItem(key);
        }

        if (method === 'set') {
          window.localStorage.setItem(key, value);
        }
      } catch (error) {
        return null;
      }

      return null;
    }

    function createId() {
      if (window.crypto && typeof window.crypto.randomUUID === 'function') {
        return window.crypto.randomUUID();
      }

      return 'vcaly-' + Math.random().toString(36).slice(2) + '-' + Date.now().toString(36);
    }

    function readCookie(name) {
      var prefix = name + '=';
      var parts = document.cookie ? document.cookie.split(';') : [];

      for (var index = 0; index < parts.length; index += 1) {
        var cookie = parts[index].trim();

        if (cookie.indexOf(prefix) === 0) {
          return decodeURIComponent(cookie.substring(prefix.length));
        }
      }

      return '';
    }

    function setCookie(name, value, maxAgeSeconds) {
      var cookie = name + '=' + encodeURIComponent(value) + '; path=/; max-age=' + maxAgeSeconds + '; SameSite=Lax';

      if (config.cookieSecure) {
        cookie += '; Secure';
      }

      document.cookie = cookie;
    }

    function getVisitorId() {
      var visitorId = readCookie(storageKeys.visitor);

      if (visitorId) {
        return visitorId;
      }

      visitorId = safeStorage('get', storageKeys.visitor);

      if (!visitorId) {
        visitorId = createId();
      }

      safeStorage('set', storageKeys.visitor, visitorId);
      setCookie(storageKeys.visitor, visitorId, 60 * 60 * 24 * 395);

      return visitorId;
    }

    function getSessionId() {
      var now = Date.now();
      var rawState = safeStorage('get', storageKeys.session);
      var sessionState = null;

      if (rawState) {
        try {
          sessionState = JSON.parse(rawState);
        } catch (error) {
          sessionState = null;
        }
      }

      if (!sessionState || !sessionState.id || !sessionState.lastActivity || (now - sessionState.lastActivity) > config.sessionTtlMs) {
        sessionState = {
          id: createId(),
          lastActivity: now
        };
      } else {
        sessionState.lastActivity = now;
      }

      safeStorage('set', storageKeys.session, JSON.stringify(sessionState));
      return sessionState.id;
    }

    function touchSession() {
      var rawState = safeStorage('get', storageKeys.session);

      if (!rawState) {
        return;
      }

      try {
        var sessionState = JSON.parse(rawState);
        sessionState.lastActivity = Date.now();
        safeStorage('set', storageKeys.session, JSON.stringify(sessionState));
      } catch (error) {
      }
    }

    function getVisibleDurationSeconds() {
      var totalVisibleMs = accumulatedVisibleMs;

      if (visibleSince) {
        totalVisibleMs += Date.now() - visibleSince;
      }

      return Math.max(0, Math.round(totalVisibleMs / 1000));
    }

    function captureVisibility() {
      if (document.visibilityState === 'hidden') {
        if (visibleSince) {
          accumulatedVisibleMs += Date.now() - visibleSince;
          visibleSince = 0;
        }
      } else if (!visibleSince) {
        visibleSince = Date.now();
      }
    }

    function getUrlParam(name) {
      try {
        return new URLSearchParams(window.location.search).get(name) || '';
      } catch (error) {
        return '';
      }
    }

    function payload(eventType) {
      var path = window.location.pathname || '/';

      return {
        event_type: eventType,
        view_uuid: pageViewId,
        visitor_id: visitorId,
        session_id: sessionId,
        page_url: window.location.href,
        page_path: path,
        page_query: window.location.search || '',
        page_title: document.title || path,
        referrer_url: document.referrer || '',
        language_code: document.documentElement.lang || navigator.language || '',
        timezone_name: (window.Intl && Intl.DateTimeFormat) ? Intl.DateTimeFormat().resolvedOptions().timeZone || '' : '',
        screen_width: window.screen ? window.screen.width || 0 : 0,
        screen_height: window.screen ? window.screen.height || 0 : 0,
        duration_seconds: getVisibleDurationSeconds(),
        utm_source: getUrlParam('utm_source'),
        utm_medium: getUrlParam('utm_medium'),
        utm_campaign: getUrlParam('utm_campaign'),
        utm_term: getUrlParam('utm_term'),
        utm_content: getUrlParam('utm_content')
      };
    }

    function sendEvent(eventType, preferBeacon) {
      var requestBody = JSON.stringify(payload(eventType));

      touchSession();

      if (preferBeacon && navigator.sendBeacon) {
        var beaconBlob = new Blob([requestBody], { type: 'application/json' });
        navigator.sendBeacon(config.endpoint, beaconBlob);
        return;
      }

      if (!window.fetch) {
        return;
      }

      window.fetch(config.endpoint, {
        method: 'POST',
        credentials: 'same-origin',
        keepalive: preferBeacon === true,
        headers: {
          'Content-Type': 'application/json'
        },
        body: requestBody
      }).catch(function () {
      });
    }

    function startHeartbeat() {
      if (heartbeatTimer) {
        window.clearInterval(heartbeatTimer);
      }

      heartbeatTimer = window.setInterval(function () {
        if (document.visibilityState === 'visible') {
          sendEvent('heartbeat', false);
        }
      }, config.heartbeatMs);
    }

    function initAnalytics() {
      if (pageViewSent) {
        return;
      }

      pageViewSent = true;
      sendEvent('page_view', false);
      startHeartbeat();
    }

    var visitorId = getVisitorId();
    var sessionId = getSessionId();
    var pageViewId = createId();

    if (document.readyState === 'loading') {
      document.addEventListener('DOMContentLoaded', initAnalytics, { once: true });
    } else {
      initAnalytics();
    }

    document.addEventListener('visibilitychange', function () {
      captureVisibility();

      if (document.visibilityState === 'hidden') {
        sendEvent('heartbeat', true);
      }
    });

    window.addEventListener('pagehide', function () {
      captureVisibility();
      sendEvent('page_exit', true);
    });

    window.addEventListener('beforeunload', function () {
      captureVisibility();
      sendEvent('page_exit', true);
    });
  })();
</script>
