<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAlndProjectRoot = dirname(__DIR__, 3);

$vcAlndSessionBootstrap = $vcAlndProjectRoot . '/vc-db/vc-ss.php';
if (is_file($vcAlndSessionBootstrap)) {
    require_once $vcAlndSessionBootstrap;
}

$vcAlndConfigBootstrap = $vcAlndProjectRoot . '/vc-db/vc-config.php';
if (is_file($vcAlndConfigBootstrap)) {
    require_once $vcAlndConfigBootstrap;
}

$vcAlndCompanyBootstrap = $vcAlndProjectRoot . '/vc-includes/cmpy/vc-cmpyDtl.php';
if (is_file($vcAlndCompanyBootstrap)) {
    require_once $vcAlndCompanyBootstrap;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <title>Lender Manager | Uniko Capital Admin</title>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAlndPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 30%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcAlndPage,
    .vcAlndPage input,
    .vcAlndPage select,
    .vcAlndPage textarea,
    .vcAlndPage button,
    .vcAlndPage a {
      font-family: inherit;
    }

    .vcAlndShell {
      display: grid;
      gap: 22px;
    }

    .vcAlndTop,
    .vcAlndSection,
    .vcAlndCard {
      border: 1px solid #dde6f0;
      border-radius: 22px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAlndTop,
    .vcAlndSection {
      padding: 22px 24px;
    }

    .vcAlndTop {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 16px;
      flex-wrap: wrap;
    }

    .vcAlndEyebrow {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.08em;
      text-transform: uppercase;
      color: #0284c7;
      margin-bottom: 6px;
    }

    .vcAlndTitle {
      font-size: 24px;
      font-weight: 800;
      color: #0f172a;
      margin: 0;
    }

    .vcAlndDesc {
      font-size: 14px;
      color: #64748b;
      margin-top: 4px;
      margin-bottom: 0;
    }

    .vcAlndFormGrid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 18px;
      margin-top: 18px;
    }

    .vcAlndFieldFull {
      grid-column: span 2;
    }

    .vcAlndLabel {
      display: block;
      font-size: 13px;
      font-weight: 700;
      color: #1e293b;
      margin-bottom: 8px;
    }

    .vcAlndLabel span {
      color: #ef4444;
    }

    .vcAlndInput,
    .vcAlndTextarea {
      width: 100%;
      padding: 12px 16px;
      border: 1px solid #cbd5e1;
      border-radius: 12px;
      font-size: 14px;
      color: #0f172a;
      background: #ffffff;
      transition: all 0.2s ease;
    }

    .vcAlndInput:focus,
    .vcAlndTextarea:focus {
      outline: none;
      border-color: #0284c7;
      box-shadow: 0 0 0 4px rgba(2, 132, 199, 0.12);
    }

    .vcAlndTextarea {
      min-height: 100px;
      resize: vertical;
    }

    .vcAlndLogoPreview {
      width: 140px;
      height: 70px;
      border: 2px dashed #cbd5e1;
      border-radius: 12px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f8fafc;
      overflow: hidden;
      margin-top: 10px;
    }

    .vcAlndLogoPreview img {
      max-width: 90%;
      max-height: 90%;
      object-fit: contain;
    }

    .vcAlndActions {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-top: 20px;
    }

    .vcAlndBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      padding: 12px 24px;
      border-radius: 12px;
      font-size: 14px;
      font-weight: 700;
      cursor: pointer;
      border: none;
      transition: all 0.2s ease;
    }

    .vcAlndBtnPrimary {
      background: #0284c7;
      color: #ffffff;
    }

    .vcAlndBtnPrimary:hover {
      background: #0369a1;
      color: #ffffff;
    }

    .vcAlndBtnSecondary {
      background: #f1f5f9;
      color: #475569;
      border: 1px solid #cbd5e1;
    }

    .vcAlndBtnSecondary:hover {
      background: #e2e8f0;
      color: #1e293b;
    }

    .vcAlndBtnDanger {
      background: #ef4444;
      color: #ffffff;
    }

    .vcAlndBtnDanger:hover {
      background: #dc2626;
    }

    .vcAlndManageList {
      display: grid;
      gap: 18px;
      margin-top: 18px;
    }

    .vcAlndItemCard {
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 20px;
      padding: 20px;
      border: 1px solid #e2e8f0;
      border-radius: 16px;
      background: #ffffff;
      transition: all 0.2s ease;
    }

    .vcAlndItemCard:hover {
      border-color: #0284c7;
      box-shadow: 0 10px 25px rgba(2, 132, 199, 0.08);
    }

    .vcAlndItemLogoBox {
      flex: 0 0 130px;
      width: 130px;
      height: 75px;
      border: 1px solid #f1f5f9;
      border-radius: 12px;
      background: #f8fafc;
      display: flex;
      align-items: center;
      justify-content: center;
      padding: 8px;
    }

    .vcAlndItemLogoBox img {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }

    .vcAlndItemContent {
      flex: 1;
      min-width: 0;
    }

    .vcAlndItemSmallTitle {
      font-size: 11px;
      font-weight: 800;
      letter-spacing: 0.06em;
      text-transform: uppercase;
      color: #0284c7;
      margin-bottom: 4px;
    }

    .vcAlndItemTitle {
      font-size: 17px;
      font-weight: 700;
      color: #0f172a;
      margin: 0 0 6px;
    }

    .vcAlndItemDesc {
      font-size: 13px;
      color: #64748b;
      line-height: 1.45;
      margin-bottom: 8px;
      display: -webkit-box;
      -webkit-line-clamp: 2;
      -webkit-box-orient: vertical;
      overflow: hidden;
    }

    .vcAlndItemLink {
      font-size: 12px;
      font-weight: 700;
      color: #0284c7;
      text-decoration: none;
    }

    .vcAlndItemActions {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-shrink: 0;
    }

    .vcAlndToast {
      position: fixed;
      bottom: 28px;
      right: 28px;
      z-index: 99999;
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 14px 22px;
      border-radius: 14px;
      font-size: 14px;
      font-weight: 700;
      color: #ffffff;
      background: #0f172a;
      box-shadow: 0 14px 35px rgba(15, 23, 42, 0.3);
      opacity: 0;
      transform: translateY(14px) scale(0.95);
      transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
      pointer-events: none;
    }

    .vcAlndToast.is-visible {
      opacity: 1;
      transform: translateY(0) scale(1);
    }

    .vcAlndToast.is-success {
      background: #0284c7;
    }

    .vcAlndToast.is-error {
      background: #ef4444;
    }

    @media (max-width: 767px) {
      .vcAlndFormGrid {
        grid-template-columns: 1fr;
      }
      .vcAlndFieldFull {
        grid-column: span 1;
      }
      .vcAlndItemCard {
        flex-direction: column;
        align-items: flex-start;
      }
      .vcAlndItemLogoBox {
        width: 100%;
      }
    }
  </style>
</head>

<body>
  <div class="container-scroller vcAlndPage">
    <div class="vcAlndToast" id="vcAlndToast" aria-live="polite"></div>
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper">
          <div class="vcAlndShell">

            

            <!-- Form Section: Add / Edit Lender -->
            <div class="vcAlndSection" id="add-lender">
              <h2 style="font-size: 18px; font-weight: 800; color: #0f172a; margin-bottom: 4px;" id="form-heading">Add New Lender</h2>
              <p style="font-size: 13px; color: #64748b; margin-bottom: 16px;">Fill out the fields below to add a new lender partner profile to the website.</p>

              <form id="lenderForm" onsubmit="handleFormSubmit(event)">
                <input type="hidden" id="lender_id" value="">

                <div class="vcAlndFormGrid">
                  <!-- 1. Logo -->
                  <div class="vcAlndFieldFull">
                    <label class="vcAlndLabel" for="logo_input">1. Lender Logo <span>*</span></label>
                    <input type="file" class="vcAlndInput" id="logo_input" accept="image/*" onchange="previewLogo(this)">
                    <input type="hidden" id="logo_url" value="/vc-themes/images/lenders/westpac-group_westpac-logo.png">
                    <div class="vcAlndLogoPreview" id="logoPreviewContainer">
                      <img src="/vc-themes/images/lenders/westpac-group_westpac-logo.png" alt="Logo Preview" id="logoPreviewImg">
                    </div>
                  </div>

                  <!-- 2. Small Title -->
                  <div>
                    <label class="vcAlndLabel" for="small_title">2. Small Category Title <span>*</span></label>
                    <input type="text" class="vcAlndInput" id="small_title" placeholder="e.g. RESIDENTIAL AND BUSINESS FINANCE" required>
                  </div>

                  <!-- 3. Title -->
                  <div>
                    <label class="vcAlndLabel" for="title">3. Main Lender Title <span>*</span></label>
                    <input type="text" class="vcAlndInput" id="title" placeholder="e.g. Westpac Home Loans and Business Finance" required>
                  </div>

                  <!-- 4. Description -->
                  <div class="vcAlndFieldFull">
                    <label class="vcAlndLabel" for="desc">4. Description <span>*</span></label>
                    <textarea class="vcAlndTextarea" id="desc" placeholder="Enter detailed description about the lender and financial products..." required></textarea>
                  </div>

                  <!-- 5. Link URL -->
                  <div class="vcAlndFieldFull">
                    <label class="vcAlndLabel" for="link_url">5. Action Link URL <span>*</span></label>
                    <input type="text" class="vcAlndInput" id="link_url" placeholder="https://yoursite.com" required>
                  </div>
                </div>

                <div class="vcAlndActions">
                  <button type="submit" class="vcAlndBtn vcAlndBtnPrimary" id="saveBtn">
                    <i class="typcn typcn-tick"></i> Save Lender
                  </button>
                  <button type="button" class="vcAlndBtn vcAlndBtnSecondary" onclick="resetForm()">
                    Cancel
                  </button>
                </div>
              </form>
            </div>

            <!-- Manage Lenders Section (Cards List Below Form) -->
            <div class="vcAlndSection" id="manage-lenders">
              <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; margin-bottom: 16px;">
                <div>
                  <h2 style="font-size: 18px; font-weight: 800; color: #0f172a; margin: 0;">Manage Lenders</h2>
                  <p style="font-size: 13px; color: #64748b; margin: 2px 0 0;">All active partner lenders currently configured for the website.</p>
                </div>
                <span class="badge badge-primary" style="font-size: 12px; padding: 6px 14px; border-radius: 12px;" id="lenderCountBadge">2 Lenders Active</span>
              </div>

              <div class="vcAlndManageList" id="lenderListContainer">
                <div style="padding: 30px; text-align: center; color: #64748b;">
                  <i class="typcn typcn-arrow-sync spin" style="font-size: 20px;"></i> Loading lenders...
                </div>
              </div>
            </div>

          </div>
        </div>
      </div>
    </div>
  </div>

  <script>
    var state = {
      lenders: [],
      toastTimer: null
    };

    function showToast(message, type) {
      var toast = document.getElementById('vcAlndToast');
      if (!toast) return;
      toast.textContent = message || '';
      toast.className = 'vcAlndToast is-visible is-' + (type || 'success');
      window.clearTimeout(state.toastTimer);
      state.toastTimer = window.setTimeout(function() {
        toast.className = 'vcAlndToast';
      }, 3500);
    }

    function escapeHtml(text) {
      if (!text) return '';
      return String(text)
        .replace(/&/g, "&amp;")
        .replace(/</g, "&lt;")
        .replace(/>/g, "&gt;")
        .replace(/"/g, "&quot;")
        .replace(/'/g, "&#039;");
    }

    function parseJsonResponse(res) {
      return res.text().then(function(text) {
        try {
          return JSON.parse(text);
        } catch (e) {
          var cleanMsg = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
          throw new Error(cleanMsg || 'Invalid response format');
        }
      });
    }

    function loadLenders() {
      fetch('/vc-db/vc-lndPost?action=fetch')
        .then(parseJsonResponse)
        .then(function(res) {
          if (res && res.ok && Array.isArray(res.data)) {
            state.lenders = res.data;
            renderLenderList();
          }
        })
        .catch(function(err) {
          console.error("Error loading lenders:", err);
        });
    }

    function renderLenderList() {
      var container = document.getElementById('lenderListContainer');
      var badge = document.getElementById('lenderCountBadge');
      if (badge) {
        badge.innerText = state.lenders.length + ' Lender' + (state.lenders.length === 1 ? '' : 's') + ' Active';
      }

      if (!state.lenders || state.lenders.length === 0) {
        container.innerHTML = '<div style="padding: 30px; text-align: center; color: #64748b;">No lenders found. Use the form above to add your first partner lender.</div>';
        return;
      }

      var html = '';
      state.lenders.forEach(function(item) {
        var logoSrc = item.logo || '/vc-themes/images/lenders/westpac-group_westpac-logo.png';
        var smallTitle = escapeHtml(item.small_title || 'FINANCE PARTNER');
        var title = escapeHtml(item.title || 'Lender Partner');
        var desc = escapeHtml(item.description || '');
        var linkUrl = escapeHtml(item.link_url || '/contact');

        html += '<div class="vcAlndItemCard" id="card-' + item.id + '">' +
          '<div class="vcAlndItemLogoBox">' +
            '<img src="' + escapeHtml(logoSrc) + '" alt="' + title + '" onerror="this.src=\'/vc-themes/images/shapes/section-title-shape-1.png\'">' +
          '</div>' +
          '<div class="vcAlndItemContent">' +
            '<div class="vcAlndItemSmallTitle">' + smallTitle + '</div>' +
            '<h3 class="vcAlndItemTitle">' + title + '</h3>' +
            '<p class="vcAlndItemDesc">' + desc + '</p>' +
            '<a href="' + linkUrl + '" target="_blank" class="vcAlndItemLink">' + linkUrl + ' →</a>' +
          '</div>' +
          '<div class="vcAlndItemActions">' +
            '<button type="button" class="vcAlndBtn vcAlndBtnSecondary" onclick="editLender(' + item.id + ')">' +
              '<i class="typcn typcn-edit"></i> Edit' +
            '</button>' +
            '<button type="button" class="vcAlndBtn vcAlndBtnDanger" onclick="deleteLender(' + item.id + ')">' +
              '<i class="typcn typcn-trash"></i> Delete' +
            '</button>' +
          '</div>' +
        '</div>';
      });

      container.innerHTML = html;
    }

    function previewLogo(input) {
      if (input.files && input.files[0]) {
        var reader = new FileReader();
        reader.onload = function (e) {
          document.getElementById('logoPreviewImg').src = e.target.result;
          document.getElementById('logo_url').value = e.target.result;
        };
        reader.readAsDataURL(input.files[0]);
      }
    }

    function resetForm() {
      document.getElementById('lender_id').value = '';
      document.getElementById('lenderForm').reset();
      document.getElementById('logo_url').value = '';
      document.getElementById('form-heading').innerText = 'Add New Lender';
      document.getElementById('saveBtn').innerHTML = '<i class="typcn typcn-tick"></i> Save Lender';
      document.getElementById('logoPreviewImg').src = '/vc-themes/images/lenders/westpac-group_westpac-logo.png';
      window.scrollTo({ top: document.getElementById('add-lender').offsetTop - 80, behavior: 'smooth' });
    }

    function editLender(id) {
      var targetId = String(id);
      var item = null;
      for (var i = 0; i < state.lenders.length; i++) {
        if (String(state.lenders[i].id) === targetId) {
          item = state.lenders[i];
          break;
        }
      }
      if (!item) {
        console.warn("Lender item not found for id:", id);
        return;
      }

      document.getElementById('lender_id').value = item.id;
      document.getElementById('form-heading').innerText = 'Edit Lender: ' + (item.title || '');
      document.getElementById('saveBtn').innerHTML = '<i class="typcn typcn-tick"></i> Update Lender';

      document.getElementById('small_title').value = item.small_title || '';
      document.getElementById('title').value = item.title || '';
      document.getElementById('desc').value = item.description || '';
      document.getElementById('link_url').value = item.link_url || '/contact';
      document.getElementById('logo_url').value = item.logo || '';
      document.getElementById('logoPreviewImg').src = item.logo || '/vc-themes/images/lenders/westpac-group_westpac-logo.png';

      window.scrollTo({ top: document.getElementById('add-lender').offsetTop - 80, behavior: 'smooth' });
    }

    function deleteLender(id) {
      var formData = new FormData();
      formData.append('action', 'delete');
      formData.append('delete_id', id);

      var card = document.getElementById('card-' + id);
      if (card) {
        card.style.opacity = '0.4';
      }

      fetch('/vc-db/vc-lndPost', {
        method: 'POST',
        body: formData
      })
        .then(parseJsonResponse)
        .then(function(res) {
          if (res && res.ok && Array.isArray(res.data)) {
            state.lenders = res.data;
            renderLenderList();
            resetForm();
            showToast(res.message || 'Lender deleted successfully!', 'success');
          } else {
            showToast(res && res.message ? res.message : 'Delete failed.', 'error');
          }
        })
        .catch(function(err) {
          showToast('Error deleting lender: ' + err.message, 'error');
        });
    }

    function handleFormSubmit(e) {
      e.preventDefault();
      var isUpdate = Boolean(document.getElementById('lender_id').value);
      var formData = new FormData();
      formData.append('action', 'save');
      formData.append('id', document.getElementById('lender_id').value);
      formData.append('small_title', document.getElementById('small_title').value);
      formData.append('title', document.getElementById('title').value);
      formData.append('desc', document.getElementById('desc').value);
      formData.append('link_url', document.getElementById('link_url').value);
      formData.append('logo', document.getElementById('logo_url').value);

      var logoFileInput = document.getElementById('logo_input');
      if (logoFileInput && logoFileInput.files && logoFileInput.files[0]) {
        formData.append('logo_file', logoFileInput.files[0]);
      }

      var saveBtn = document.getElementById('saveBtn');
      if (saveBtn) {
        saveBtn.disabled = true;
        saveBtn.innerHTML = '<i class="typcn typcn-arrow-sync spin"></i> Saving...';
      }

      fetch('/vc-db/vc-lndPost', {
        method: 'POST',
        body: formData
      })
        .then(parseJsonResponse)
        .then(function(res) {
          if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = isUpdate ? '<i class="typcn typcn-tick"></i> Update Lender' : '<i class="typcn typcn-tick"></i> Save Lender';
          }
          if (res && res.ok && Array.isArray(res.data)) {
            state.lenders = res.data;
            renderLenderList();
            resetForm();
            showToast(res.message || (isUpdate ? 'Lender updated successfully!' : 'Lender saved successfully!'), 'success');
          } else {
            showToast(res && res.message ? res.message : 'Save failed.', 'error');
          }
        })
        .catch(function(err) {
          if (saveBtn) {
            saveBtn.disabled = false;
            saveBtn.innerHTML = isUpdate ? '<i class="typcn typcn-tick"></i> Update Lender' : '<i class="typcn typcn-tick"></i> Save Lender';
          }
          showToast('Error saving lender: ' + err.message, 'error');
        });
    }

    document.addEventListener('DOMContentLoaded', function() {
      loadLenders();
    });
  </script>
</body>

</html>
