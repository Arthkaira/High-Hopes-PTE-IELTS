<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}
require_once __DIR__ . '/_frm-lib.php';

$vcFrmPage = vcFrmPageConfig('lm');
$vcFrmJsConfig = array(
    'tableId' => 'vcFrmLeadTable',
    'refreshButtonId' => 'vcFrmLeadRefresh',
    'deleteAllButtonId' => 'vcFrmLeadDeleteAll',
    'toastId' => 'vcFrmLeadToast',
    'modalId' => 'vcFrmLeadModal',
    'modalTitleId' => 'vcFrmLeadModalTitle',
    'modalSubId' => 'vcFrmLeadModalSub',
    'modalBodyId' => 'vcFrmLeadModalBody',
    'modalCloseId' => 'vcFrmLeadModalClose',
    'fetchUrl' => 'lm-f',
    'viewUrl' => 'lm-v',
    'deleteUrl' => 'lm-d',
    'pageTitle' => $vcFrmPage['page_title'],
    'columns' => array(
        array('data' => 'date_display', 'title' => 'Date', 'kind' => 'date', 'sortField' => 'date_sort'),
        array('data' => 'full_name', 'title' => 'Full Name'),
        array('data' => 'phone', 'title' => 'Phone'),
        array('data' => 'email', 'title' => 'Email', 'kind' => 'email'),
        array('data' => 'service', 'title' => 'Service'),
        array('data' => 'loan_amount', 'title' => 'Loan Amount'),
    ),
);
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <link rel="stylesheet" href="https://cdn.datatables.net/2.3.8/css/dataTables.dataTables.min.css">
  <link rel="stylesheet" href="frm-leads.css">
</head>

<body>
  <div class="container-scroller vcFrmLeadPage">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcFrmLeadWrap">
            <section class="vcFrmLeadTop">
              <div class="vcFrmLeadHead">
                <span class="vcFrmLeadEyebrow"><i class="mdi mdi-calculator-variant-outline"></i> Forms Manager</span>
                <h1 class="vcFrmLeadTitle"><?= htmlspecialchars($vcFrmPage['page_title'], ENT_QUOTES, 'UTF-8'); ?></h1>
                <p class="vcFrmLeadCopy"><?= htmlspecialchars($vcFrmPage['page_copy'], ENT_QUOTES, 'UTF-8'); ?></p>
              </div>
              <div class="vcFrmLeadTools">
                <button type="button" class="vcFrmLeadBtn" id="vcFrmLeadRefresh"><i class="mdi mdi-refresh"></i> Refresh</button>
                <button type="button" class="vcFrmLeadBtn is-danger" id="vcFrmLeadDeleteAll"><i class="mdi mdi-delete-sweep-outline"></i> Delete All</button>
              </div>
            </section>

            <section class="vcFrmLeadCard">
              <div class="vcFrmLeadCardHeader">
              </div>
              <div class="vcFrmLeadCardBody">
                <div class="vcFrmLeadTableWrap">
                  <table id="vcFrmLeadTable" class="vcFrmLeadTable display" style="width:100%">
                    <thead>
                      <tr>
                        <th>Date</th>
                        <th>Full Name</th>
                        <th>Phone</th>
                        <th>Email</th>
                        <th>Service</th>
                        <th>Loan Amount</th>
                        <th>Action</th>
                      </tr>
                    </thead>
                    <tbody></tbody>
                  </table>
                </div>
              </div>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <div class="vcFrmLeadToast" id="vcFrmLeadToast"></div>

  <div class="vcFrmLeadModal" id="vcFrmLeadModal" hidden>
    <div class="vcFrmLeadModalCard" role="dialog" aria-modal="true" aria-labelledby="vcFrmLeadModalTitle">
      <div class="vcFrmLeadModalHead">
        <div>
          <h3 class="vcFrmLeadModalTitle" id="vcFrmLeadModalTitle">Lead Details</h3>
          <div class="vcFrmLeadModalSub" id="vcFrmLeadModalSub"></div>
        </div>
        <button type="button" class="vcFrmLeadModalClose" id="vcFrmLeadModalClose"><i class="mdi mdi-close"></i></button>
      </div>
      <div class="vcFrmLeadModalBody" id="vcFrmLeadModalBody"></div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script src="https://cdn.datatables.net/2.3.8/js/dataTables.min.js"></script>
  <script>
    window.vcFrmLeadConfig = <?= json_encode($vcFrmJsConfig, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE); ?>;
  </script>
  <script src="frm-leads.js"></script>
</body>

</html>
