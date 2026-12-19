<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

if (!function_exists('vc_admin_route_url')) {
    require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
}

if (function_exists('vc_admin_current_route_path') && vc_admin_current_route_path() === 'hcb/ahcb') {
    return;
}

$vcHcbNotifyUrl = vc_admin_route_url('hcb/ahcb-notify');
$vcHcbManageUrl = vc_admin_route_url('hcb/ahcb');
?>
<div class="vcHcbNotifyCard" id="vcHcbNotifyCard" hidden>
  <div class="vcHcbNotifyAccent"></div>
  <div class="vcHcbNotifyIcon"><img src="/vc-admin/vc-content/bots/hbot.png" alt="AI Assistant"></div>
  <div class="vcHcbNotifyBody">
    <div class="vcHcbNotifyLabel">Human Chat Bot</div>
    <h4 class="vcHcbNotifyTitle" id="vcHcbNotifyTitle">A visitor needs a reply</h4>
    <p class="vcHcbNotifyText" id="vcHcbNotifyText">A new chat is waiting for a human response.</p>
    <div class="vcHcbNotifyMeta" id="vcHcbNotifyMeta"></div>
    <div class="vcHcbNotifyActions">
      <button type="button" class="vcHcbNotifyBtn is-muted" id="vcHcbNotifyDismiss">Decline</button>
      <button type="button" class="vcHcbNotifyBtn is-primary" id="vcHcbNotifyAnswer">Open Chat</button>
    </div>
  </div>
</div>

<audio id="vcHcbNotifyAudio" preload="auto">
  <source src="/vc-content/sounds/hbot.mp3" type="audio/mpeg">
</audio>

<style>
  .vcHcbNotifyCard {
    position: fixed;
    right: 22px;
    bottom: 22px;
    z-index: 1800;
    display: grid;
    grid-template-columns: 4px 54px minmax(0, 1fr);
    gap: 14px;
    width: min(390px, calc(100vw - 32px));
    padding: 18px;
    border: 1px solid rgba(16, 35, 60, 0.1);
    border-radius: 24px;
    background: #fff;
    box-shadow: 0 26px 56px rgba(11, 31, 64, 0.18);
  }

  .vcHcbNotifyAccent {
    border-radius: 999px;
    background: linear-gradient(180deg, #0a58a8 0%, #25a5e6 100%);
  }

  .vcHcbNotifyIcon {
    display: flex;
    align-items: center;
    justify-content: center;
    width: 54px;
    height: 54px;
    border-radius: 50%;
    overflow: hidden;
    color: #fff;
    font-size: 18px;
    font-weight: 700;
    letter-spacing: 0.04em;
    background: #0a58a8;
  }

  .vcHcbNotifyIcon img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
  }

  .vcHcbNotifyBody {
    min-width: 0;
  }

  .vcHcbNotifyLabel {
    color: #0a58a8;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
  }

  .vcHcbNotifyTitle {
    margin: 5px 0 6px;
    color: #10233c;
    font-size: 17px;
    font-weight: 800;
    line-height: 1.3;
  }

  .vcHcbNotifyText {
    margin: 0;
    color: #5f7288;
    font-size: 13px;
    line-height: 1.55;
    word-break: break-word;
  }

  .vcHcbNotifyMeta {
    margin-top: 8px;
    color: #7a8aa1;
    font-size: 12px;
    line-height: 1.45;
  }

  .vcHcbNotifyActions {
    display: flex;
    gap: 10px;
    margin-top: 14px;
  }

  .vcHcbNotifyBtn {
    border: 0;
    border-radius: 999px;
    padding: 10px 16px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
  }

  .vcHcbNotifyBtn.is-muted {
    color: #10233c;
    background: #eef2f7;
  }

  .vcHcbNotifyBtn.is-primary {
    color: #fff;
    background: #0a58a8;
  }

  @media (max-width: 575px) {
    .vcHcbNotifyCard {
      left: 16px;
      right: 16px;
      bottom: 16px;
      width: auto;
    }
  }
</style>

<script>
  (function () {
    if (window.vcHcbNotifyBooted) {
      return;
    }

    window.vcHcbNotifyBooted = true;

    const notifyUrl = <?php echo json_encode($vcHcbNotifyUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const manageUrl = <?php echo json_encode($vcHcbManageUrl, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
    const root = document.getElementById('vcHcbNotifyCard');
    const title = document.getElementById('vcHcbNotifyTitle');
    const text = document.getElementById('vcHcbNotifyText');
    const meta = document.getElementById('vcHcbNotifyMeta');
    const dismissButton = document.getElementById('vcHcbNotifyDismiss');
    const answerButton = document.getElementById('vcHcbNotifyAnswer');
    const audio = document.getElementById('vcHcbNotifyAudio');
    const snoozeKey = 'vcHcbNotifySnooze';
    const seenKey = 'vcHcbNotifySeen';
    let activeThread = '';
    let activeSignature = '';
    let pendingSignature = '';
    let stopTimer = 0;
    let playCount = 0;
    let audioUnlocked = false;

    function cleanupAudioUnlockListeners() {
      document.removeEventListener('pointerdown', handleAudioUnlock, true);
      document.removeEventListener('keydown', handleAudioUnlock, true);
      document.removeEventListener('touchstart', handleAudioUnlock, true);
    }

    function flushPendingSignature() {
      if (!audioUnlocked || pendingSignature === '') {
        return;
      }

      const signature = pendingSignature;
      pendingSignature = '';
      playSound(signature);
    }

    function unlockAudio() {
      if (!audio || audioUnlocked) {
        audioUnlocked = true;
        flushPendingSignature();
        return;
      }

      try {
        audio.muted = true;
        const playPromise = audio.play();

        if (playPromise && typeof playPromise.then === 'function') {
          playPromise.then(function () {
            audio.pause();
            try {
              audio.currentTime = 0;
            } catch (error) {
            }
            audio.muted = false;
            audioUnlocked = true;
            cleanupAudioUnlockListeners();
            flushPendingSignature();
          }).catch(function () {
            audio.muted = false;
          });
          return;
        }

        audio.pause();
        try {
          audio.currentTime = 0;
        } catch (error) {
        }
        audio.muted = false;
        audioUnlocked = true;
        cleanupAudioUnlockListeners();
        flushPendingSignature();
      } catch (error) {
        audio.muted = false;
      }
    }

    function handleAudioUnlock() {
      unlockAudio();
    }

    function stopSound() {
      window.clearTimeout(stopTimer);
      playCount = 0;
      activeSignature = '';

      if (!audio) {
        return;
      }

      audio.pause();
      try {
        audio.currentTime = 0;
      } catch (error) {
      }
      audio.onended = null;
    }

    function playSound(signature) {
      if (!audio || activeSignature === signature) {
        return;
      }

       if (!audioUnlocked) {
        pendingSignature = signature;
        return;
      }

      stopSound();
      activeSignature = signature;

      function loopOnce() {
        if (!audio || playCount >= 5) {
          stopSound();
          return;
        }

        playCount += 1;
        const playPromise = audio.play();
        if (playPromise && typeof playPromise.catch === 'function') {
          playPromise.catch(function () {
          });
        }
      }

      audio.onended = function () {
        if (playCount < 5) {
          loopOnce();
        } else {
          stopSound();
        }
      };

      loopOnce();
      stopTimer = window.setTimeout(stopSound, 10000);
    }

    function hideCard() {
      if (root) {
        root.hidden = true;
      }
    }

    function showCard(alert) {
      if (!root) {
        return;
      }

      activeThread = String(alert.thread_uuid || '');
      title.textContent = alert.user_name ? alert.user_name + ' is waiting for a reply' : 'A visitor needs a reply';
      text.textContent = alert.preview || alert.concern || 'A new chat is waiting for a human response.';
      meta.textContent = alert.status === 'live'
        ? 'Live conversation with new visitor activity.'
        : 'Open the chat to review details or take over from AI.';
      root.hidden = false;
    }

    function isSnoozed(threadUuid) {
      try {
        const raw = localStorage.getItem(snoozeKey);
        if (!raw) {
          return false;
        }

        const data = JSON.parse(raw);
        return data && data.thread === threadUuid && Number(data.until || 0) > Date.now();
      } catch (error) {
        return false;
      }
    }

    function snooze(threadUuid, durationMs) {
      try {
        localStorage.setItem(snoozeKey, JSON.stringify({
          thread: threadUuid,
          until: Date.now() + Math.max(1000, Number(durationMs || 120000))
        }));
      } catch (error) {
      }
    }

    window.vcHcbStopNotifySound = function () {
      stopSound();
      hideCard();
    };

    window.vcHcbSnoozeThread = function (threadUuid, durationMs) {
      if (threadUuid) {
        snooze(threadUuid, durationMs || 120000);
      }
      stopSound();
      hideCard();
    };

    async function poll() {
      try {
        const response = await fetch(notifyUrl, {
          credentials: 'same-origin',
          headers: {
            Accept: 'application/json'
          }
        });

        const data = await response.json();
        if (!data || !data.ok) {
          hideCard();
          stopSound();
          return;
        }

        const alerts = Array.isArray(data.alerts) ? data.alerts : [];
        if (alerts.length < 1) {
          hideCard();
          stopSound();
          return;
        }

        const first = alerts[0];
        const threadUuid = String(first.thread_uuid || '');
        if (!threadUuid || isSnoozed(threadUuid)) {
          hideCard();
          stopSound();
          return;
        }

        const signature = [threadUuid, first.last_message_at || '', first.unread_admin || 0].join('|');
        const seenSignature = localStorage.getItem(seenKey) || '';
        if (seenSignature !== signature) {
          localStorage.setItem(seenKey, signature);
          playSound(signature);
        }

        showCard(first);
      } catch (error) {
      }
    }

    dismissButton.addEventListener('click', function () {
      if (activeThread) {
        snooze(activeThread, 120000);
      }
      stopSound();
      hideCard();
    });

    answerButton.addEventListener('click', function () {
      stopSound();
      if (activeThread) {
        snooze(activeThread, 30000);
        window.location.href = manageUrl + '?thread=' + encodeURIComponent(activeThread);
        return;
      }

      window.location.href = manageUrl;
    });

    document.addEventListener('pointerdown', handleAudioUnlock, true);
    document.addEventListener('keydown', handleAudioUnlock, true);
    document.addEventListener('touchstart', handleAudioUnlock, true);

    poll();
    window.setInterval(poll, 7000);
  })();
</script>
