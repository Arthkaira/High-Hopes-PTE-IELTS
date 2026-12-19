<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once dirname(__DIR__, 3) . '/vc-admin/vc-secure/vc-auth.php';
require_once dirname(__DIR__, 3) . '/vc-includes/aly/aly-lib.php';

$vcAlyRange = vcAlyDateRange($_GET['from'] ?? null, $_GET['to'] ?? null);
$vcAlyOverviewUrl = vc_admin_route_url('aly/aaly');
$vcAlyLiveUrl = vc_admin_route_url('aly/aaly-live');
$vcAlyDataUrl = vc_admin_route_url('aly/aaly-data');

if (isset($_GET['export']) && $_GET['export'] === 'csv') {
    vcAlyStreamCsv(vc_db(), $vcAlyRange);
}

$vcAlyConfig = array(
    'dataUrl' => $vcAlyDataUrl,
    'exportUrl' => $vcAlyOverviewUrl,
    'from' => $vcAlyRange['from'],
    'to' => $vcAlyRange['to'],
    'refreshMs' => 60000,
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <link rel="stylesheet" href="aaly.css">
</head>

<body>
  <div class="container-scroller vcAlyDashPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>
    <?php require_once '../../vc-includes/vc-dshBc.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAlyDashWrap">
            <section class="vcAlyDashHero">
              <div class="vcAlyDashHeroCopy">
                <span class="vcAlyDashEyebrow"><i class="mdi mdi-chart-line"></i> First-party analytics</span>
                <h1 class="vcAlyDashTitle">Website traffic intelligence</h1>
                <p class="vcAlyDashText">Track visitor sessions, landing sources, live activity, country traffic, page journeys and engagement time from your own site data.</p>
                <div class="vcAlyDashMeta">
                  <span class="vcAlyDashMetaItem" id="vcAlyDashRangeLabel"><?php echo htmlspecialchars($vcAlyRange['label'], ENT_QUOTES, 'UTF-8'); ?></span>
                  <span class="vcAlyDashMetaItem" id="vcAlyDashRefreshState">Auto refresh every 60 seconds</span>
                </div>
              </div>
              <form class="vcAlyDashFilters" id="vcAlyDashFilters">
                <div class="vcAlyDashFieldGroup">
                  <label class="vcAlyDashLabel" for="vcAlyDashFrom">From</label>
                  <input type="date" class="vcAlyDashInput" id="vcAlyDashFrom" name="from" value="<?php echo htmlspecialchars($vcAlyRange['from'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="vcAlyDashFieldGroup">
                  <label class="vcAlyDashLabel" for="vcAlyDashTo">To</label>
                  <input type="date" class="vcAlyDashInput" id="vcAlyDashTo" name="to" value="<?php echo htmlspecialchars($vcAlyRange['to'], ENT_QUOTES, 'UTF-8'); ?>">
                </div>
                <div class="vcAlyDashQuickRanges">
                  <button type="button" class="btn btn-info vcAlyDashQuickBtn" data-range-days="7">7D</button>
                  <button type="button" class="btn btn-warning vcAlyDashQuickBtn" data-range-days="30">30D</button>
                  <button type="button" class="btn btn-danger vcAlyDashQuickBtn" data-range-days="90">90D</button>
                </div>
                <div class="vcAlyDashFilterActions">
                  <button type="submit" class="btn btn-primary vcAlyDashBtn" id="vcAlyDashApply">Apply filters</button>
                  <button type="button" class="btn btn-secondary vcAlyDashBtn" id="vcAlyDashRefresh">Refresh</button>
                  <button type="button" class="btn btn-success vcAlyDashBtn" id="vcAlyDashExport">Download CSV</button>
                </div>
              </form>
            </section>

            <section class="vcAlyDashKpis">
              <article class="vcAlyDashKpiCard">
                <span class="vcAlyDashKpiLabel">Pageviews</span>
                <strong class="vcAlyDashKpiValue" id="vcAlyDashKpiPageviews">--</strong>
                <span class="vcAlyDashKpiHint">Tracked page loads in selected range</span>
              </article>
              <article class="vcAlyDashKpiCard">
                <span class="vcAlyDashKpiLabel">Visitors</span>
                <strong class="vcAlyDashKpiValue" id="vcAlyDashKpiVisitors">--</strong>
                <span class="vcAlyDashKpiHint">Unique first-party visitors</span>
              </article>
              <article class="vcAlyDashKpiCard">
                <span class="vcAlyDashKpiLabel">Sessions</span>
                <strong class="vcAlyDashKpiValue" id="vcAlyDashKpiSessions">--</strong>
                <span class="vcAlyDashKpiHint">Browsing sessions captured</span>
              </article>
              <a class="vcAlyDashKpiCard vcAlyDashKpiCardLink" href="<?php echo htmlspecialchars($vcAlyLiveUrl, ENT_QUOTES, 'UTF-8'); ?>" aria-label="Open live analytics view">
                <span class="vcAlyDashKpiLabel">Live sessions</span>
                <strong class="vcAlyDashKpiValue" id="vcAlyDashKpiLive">--</strong>
                <span class="vcAlyDashKpiHint">Active in the last 5 minutes</span>
                <span class="vcAlyDashKpiCta">Open live orbit <i class="mdi mdi-arrow-top-right"></i></span>
              </a>
              <article class="vcAlyDashKpiCard">
                <span class="vcAlyDashKpiLabel">Avg. time on page</span>
                <strong class="vcAlyDashKpiValue" id="vcAlyDashKpiAvgDuration">--</strong>
                <span class="vcAlyDashKpiHint">Visible engagement time per page</span>
              </article>
              <article class="vcAlyDashKpiCard">
                <span class="vcAlyDashKpiLabel">Bounce rate</span>
                <strong class="vcAlyDashKpiValue" id="vcAlyDashKpiBounce">--</strong>
                <span class="vcAlyDashKpiHint">Single-page sessions in range</span>
              </article>
            </section>

            <section class="vcAlyDashGrid vcAlyDashCharts">
              <article class="vcAlyDashPanel vcAlyDashPanelWide">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Traffic trend</h2>
                    <p class="vcAlyDashPanelText">Daily movement of pageviews, visitors and sessions.</p>
                  </div>
                </div>
                <div class="vcAlyDashCanvasWrap">
                  <canvas id="vcAlyDashTrendChart" height="120"></canvas>
                </div>
              </article>

              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Devices</h2>
                    <p class="vcAlyDashPanelText">Desktop, mobile and tablet share.</p>
                  </div>
                </div>
                <div class="vcAlyDashCanvasWrap">
                  <canvas id="vcAlyDashDeviceChart" height="220"></canvas>
                </div>
              </article>

              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Traffic mix</h2>
                    <p class="vcAlyDashPanelText">Direct, referral, organic and campaign sources.</p>
                  </div>
                </div>
                <div class="vcAlyDashCanvasWrap">
                  <canvas id="vcAlyDashSourceChart" height="220"></canvas>
                </div>
              </article>

              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Country traffic</h2>
                    <p class="vcAlyDashPanelText">Top countries sending traffic to the site.</p>
                  </div>
                </div>
                <div class="vcAlyDashCanvasWrap">
                  <canvas id="vcAlyDashCountryChart" height="220"></canvas>
                </div>
              </article>

              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Top referrers</h2>
                    <p class="vcAlyDashPanelText">External domains sending the most visits.</p>
                  </div>
                </div>
                <div class="vcAlyDashList" id="vcAlyDashReferrers"></div>
              </article>
            </section>

            <section class="vcAlyDashTables">
              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Top pages</h2>
                    <p class="vcAlyDashPanelText">Most visited URLs with visitor and duration context.</p>
                  </div>
                </div>
                <div class="table-responsive">
                  <table class="vcAlyDashTable">
                    <thead>
                      <tr>
                        <th>Page</th>
                        <th>Views</th>
                        <th>Visitors</th>
                        <th>Avg. time</th>
                      </tr>
                    </thead>
                    <tbody id="vcAlyDashTopPages"></tbody>
                  </table>
                </div>
              </article>

              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Live sessions</h2>
                    <p class="vcAlyDashPanelText">Current active sessions based on last 5-minute activity.</p>
                  </div>
                  <a class="btn btn-primary btn-sm vcAlyDashMiniLink" href="<?php echo htmlspecialchars($vcAlyLiveUrl, ENT_QUOTES, 'UTF-8'); ?>">Open live view</a>
                </div>
                <div class="table-responsive">
                  <table class="vcAlyDashTable">
                    <thead>
                      <tr>
                        <th>Page</th>
                        <th>Country</th>
                        <th>Device</th>
                        <th>Source</th>
                        <th>Last seen</th>
                      </tr>
                    </thead>
                    <tbody id="vcAlyDashLiveSessions"></tbody>
                  </table>
                </div>
              </article>

              <article class="vcAlyDashPanel">
                <div class="vcAlyDashPanelHead">
                  <div>
                    <h2 class="vcAlyDashPanelTitle">Recent journeys</h2>
                    <p class="vcAlyDashPanelText">Latest session paths across the selected date range.</p>
                  </div>
                </div>
                <div class="table-responsive">
                  <table class="vcAlyDashTable">
                    <thead>
                      <tr>
                        <th>Session</th>
                        <th>Journey</th>
                        <th>Pages</th>
                        <th>Duration</th>
                        <th>Last active</th>
                      </tr>
                    </thead>
                    <tbody id="vcAlyDashJourneys"></tbody>
                  </table>
                </div>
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
    window.vcAlyDashConfig = <?php echo json_encode($vcAlyConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="aaly.js"></script>
</body>

</html>
