<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';

$vcAlyLiveOverviewUrl = vc_admin_route_url('aly/aaly');
$vcAlyLiveDataUrl = vc_admin_route_url('aly/aaly-live-data');

$vcAlyLiveConfig = array(
    'dataUrl' => $vcAlyLiveDataUrl,
    'overviewUrl' => $vcAlyLiveOverviewUrl,
    'mapUrl' => '../../../assets/img/bg/map.png',
    'mapFallbackUrl' => '/assets/img/bg/map.png',
    'mapFallbackUrl2' => '../../../assets/img/bg/map2.png',
    'refreshMs' => 10000,
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Live Analytics | Uniko Capital Admin</title>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <link rel="stylesheet" href="aaly-live.css">
</head>

<body>
  <div class="container-scroller vcAlyLivePage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAlyLiveWrap">
            <section class="vcAlyLiveHero">
              <div class="vcAlyLiveHeroCopy">
                <a class="btn btn-secondary btn-sm vcAlyLiveBackLink" href="<?php echo htmlspecialchars($vcAlyLiveOverviewUrl, ENT_QUOTES, 'UTF-8'); ?>"><i class="mdi mdi-arrow-left"></i> Back to analytics overview</a>
                <span class="btn btn-info btn-sm vcAlyLiveEyebrow vcAlyLiveOrbitBadge"><i class="mdi mdi-orbit"></i> Live traffic orbit</span>
                <h1 class="vcAlyLiveTitle">Realtime audience pulse</h1>
                <p class="vcAlyLiveText">Watch active sessions appear as illuminated location pulses, orbit the globe by dragging, and track live pages, sources and country clusters in one focused view.</p>
              </div>
              <div class="vcAlyLiveHeroMeta">
                <span class="vcAlyLiveMetaPill" id="vcAlyLiveRefreshState">Connecting to live stream...</span>
                <span class="vcAlyLiveMetaPill">Window: last 5 minutes</span>
              </div>
            </section>

            <section class="vcAlyLiveStats">
              <article class="vcAlyLiveStatCard">
                <span class="vcAlyLiveStatLabel">Visitors right now</span>
                <strong class="vcAlyLiveStatValue" id="vcAlyLiveSummarySessions">--</strong>
                <span class="vcAlyLiveStatHint">Unique active sessions streaming now</span>
              </article>
              <article class="vcAlyLiveStatCard">
                <span class="vcAlyLiveStatLabel">Countries active</span>
                <strong class="vcAlyLiveStatValue" id="vcAlyLiveSummaryCountries">--</strong>
                <span class="vcAlyLiveStatHint">Distinct live locations on the board</span>
              </article>
              <article class="vcAlyLiveStatCard">
                <span class="vcAlyLiveStatLabel">Pages active</span>
                <strong class="vcAlyLiveStatValue" id="vcAlyLiveSummaryPages">--</strong>
                <span class="vcAlyLiveStatHint">Pages with active visitor presence</span>
              </article>
              <article class="vcAlyLiveStatCard">
                <span class="vcAlyLiveStatLabel">Mobile share</span>
                <strong class="vcAlyLiveStatValue" id="vcAlyLiveSummaryMobile">--</strong>
                <span class="vcAlyLiveStatHint">Mobile and tablet share of live sessions</span>
              </article>
              <article class="vcAlyLiveStatCard">
                <span class="vcAlyLiveStatLabel">Top location</span>
                <strong class="vcAlyLiveStatValue vcAlyLiveStatValueText" id="vcAlyLiveSummaryLocation">--</strong>
                <span class="vcAlyLiveStatHint">Most active location in the current window</span>
              </article>
              <article class="vcAlyLiveStatCard">
                <span class="vcAlyLiveStatLabel">Top source</span>
                <strong class="vcAlyLiveStatValue vcAlyLiveStatValueText" id="vcAlyLiveSummarySource">--</strong>
                <span class="vcAlyLiveStatHint">Dominant source among active visitors</span>
              </article>
            </section>

            <section class="vcAlyLiveMain">
              <article class="vcAlyLiveStagePanel">
                <div class="vcAlyLivePanelHead">
                  <div>
                    <h2 class="vcAlyLivePanelTitle">Interactive live orbit</h2>
                    <p class="vcAlyLivePanelText">Drag to revolve the globe, scroll to zoom, and hover pins to inspect current location clusters.</p>
                  </div>
                  <div class="vcAlyLiveControls">
                    <button type="button" class="btn btn-info btn-sm vcAlyLiveControlBtn" id="vcAlyLiveToggleOrbit">Pause orbit</button>
                    <button type="button" class="btn btn-warning btn-sm vcAlyLiveControlBtn" id="vcAlyLiveResetView">Reset view</button>
                  </div>
                </div>
                <div class="vcAlyLiveCanvasShell">
                  <canvas class="vcAlyLiveCanvas" id="vcAlyLiveCanvas"></canvas>
                  <div class="vcAlyLiveCanvasOverlay">
                    <span class="vcAlyLiveStageBadge" id="vcAlyLiveStageBadge">Live locations: 0</span>
                    <span class="vcAlyLiveStageTip">Tip: click a location card to focus dots from that country.</span>
                  </div>
                  <div class="vcAlyLiveTooltip" id="vcAlyLiveTooltip" hidden></div>
                </div>
              </article>

              <aside class="vcAlyLiveSideRail">
                <article class="vcAlyLivePanel">
                  <div class="vcAlyLivePanelHead">
                  <div>
                    <h2 class="vcAlyLivePanelTitle">Active locations</h2>
                    <p class="vcAlyLivePanelText">Country clusters ranked by current live load.</p>
                  </div>
                    <button type="button" class="btn btn-danger btn-sm vcAlyLiveGhostBtn" id="vcAlyLiveClearFocus">Clear focus</button>
                  </div>
                  <div class="vcAlyLiveSearchWrap">
                    <i class="mdi mdi-map-search vcAlyLiveSearchIcon"></i>
                    <input type="text" class="vcAlyLiveSearchInput" id="vcAlyLiveSearchInput" placeholder="Search country or code">
                  </div>
                  <div class="vcAlyLiveLocationList" id="vcAlyLiveLocationList"></div>
                </article>

                <article class="vcAlyLivePanel">
                  <div class="vcAlyLivePanelHead">
                    <div>
                      <h2 class="vcAlyLivePanelTitle">Session stream</h2>
                      <p class="vcAlyLivePanelText">Latest active pages and visitor contexts.</p>
                    </div>
                  </div>
                  <div class="vcAlyLiveSessionFeed" id="vcAlyLiveSessionFeed"></div>
                </article>
              </aside>
            </section>

            <section class="vcAlyLiveInsightGrid">
              <article class="vcAlyLivePanel">
                <div class="vcAlyLivePanelHead">
                  <div>
                    <h2 class="vcAlyLivePanelTitle">Sources right now</h2>
                    <p class="vcAlyLivePanelText">Traffic sources currently feeding the live audience.</p>
                  </div>
                </div>
                <div class="vcAlyLiveMetricList" id="vcAlyLiveSourceList"></div>
              </article>
              <article class="vcAlyLivePanel">
                <div class="vcAlyLivePanelHead">
                  <div>
                    <h2 class="vcAlyLivePanelTitle">Pages in motion</h2>
                    <p class="vcAlyLivePanelText">Pages with the highest concurrent live activity.</p>
                  </div>
                </div>
                <div class="vcAlyLiveMetricList" id="vcAlyLivePageList"></div>
              </article>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script>
    window.vcAlyLiveConfig = <?php echo json_encode($vcAlyLiveConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="aaly-live.js"></script>
</body>

</html>
