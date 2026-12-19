<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

$vcAblgAdminRoot = realpath(dirname(__DIR__, 2));
$vcAblgProjectRoot = realpath(dirname(__DIR__, 3));

if ($vcAblgAdminRoot === false || $vcAblgProjectRoot === false) {
    http_response_code(500);
    exit('Project root could not be resolved.');
}

$vcAblgSessionBootstrap = $vcAblgProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-ss.php';
if (is_file($vcAblgSessionBootstrap)) {
    require_once $vcAblgSessionBootstrap;
}

require_once $vcAblgProjectRoot . DIRECTORY_SEPARATOR . 'vc-db' . DIRECTORY_SEPARATOR . 'vc-config.php';
$vcAblgCompanyBootstrap = $vcAblgProjectRoot . DIRECTORY_SEPARATOR . 'vc-includes' . DIRECTORY_SEPARATOR . 'cmpy' . DIRECTORY_SEPARATOR . 'vc-cmpyDtl.php';
if (is_file($vcAblgCompanyBootstrap)) {
    require_once $vcAblgCompanyBootstrap;
}
?>
<!DOCTYPE html>
<html lang="en">

<head>
  <?php require_once '../../vc-includes/vc-hLnk.php'; ?>
  <style>
    .vcAblgPage .content-wrapper {
      background:
        radial-gradient(circle at top left, rgba(14, 165, 233, 0.10) 0, rgba(14, 165, 233, 0) 30%),
        linear-gradient(180deg, #f5f8fd 0%, #edf4fb 100%);
    }

    .vcAblgPage,
    .vcAblgPage input,
    .vcAblgPage select,
    .vcAblgPage button,
    .vcAblgPage a {
      font-family: inherit;
    }

    .vcAblgShell {
      display: grid;
      gap: 18px;
    }

    .vcAblgTop,
    .vcAblgSection,
    .vcAblgStatCard,
    .vcAblgPostCard {
      border: 1px solid #dde6f0;
      border-radius: 22px;
      background: rgba(255, 255, 255, 0.98);
      box-shadow: 0 18px 36px rgba(15, 23, 42, 0.05);
    }

    .vcAblgTop,
    .vcAblgSection {
      padding: 18px 20px;
    }

    .vcAblgTop {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 18px;
      flex-wrap: wrap;
    }

    .vcAblgTitle,
    .vcAblgSectionTitle {
      margin: 0;
      color: #0f172a;
      font-size: 20px;
      font-weight: 700;
      line-height: 1.2;
    }

    .vcAblgCopy,
    .vcAblgSectionCopy,
    .vcAblgMeta,
    .vcAblgHint {
      margin: 6px 0 0;
      color: #64748b;
      font-size: 12px;
      line-height: 1.7;
    }

    .vcAblgToolbar,
    .vcAblgFilters,
    .vcAblgPostActions,
    .vcAblgCardFoot {
      display: flex;
      align-items: center;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAblgBtn {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      gap: 8px;
      min-height: 40px;
      padding: 0 16px;
      border: 1px solid #d7e2ee;
      border-radius: 14px;
      background: #ffffff;
      color: #0f172a;
      font-size: 13px;
      font-weight: 600;
      line-height: 1;
      text-decoration: none;
      box-shadow: 0 10px 24px rgba(15, 23, 42, 0.06);
      transition: 0.18s ease;
      cursor: pointer;
    }

    .vcAblgBtnIcon {
      width: 16px;
      height: 16px;
      display: block;
      flex-shrink: 0;
      fill: none;
      stroke: currentColor;
      stroke-width: 2;
      stroke-linecap: round;
      stroke-linejoin: round;
    }

    .vcAblgBtn:hover {
      color: #0f172a;
      text-decoration: none;
      border-color: rgba(14, 116, 144, 0.24);
      box-shadow: 0 14px 28px rgba(15, 23, 42, 0.09);
    }

    .vcAblgBtn[disabled] {
      opacity: 0.55;
      cursor: not-allowed;
      pointer-events: none;
      box-shadow: none;
    }

    .vcAblgBtn.btn-primary,
    .vcAblgBtn.btn-success,
    .vcAblgBtn.btn-warning,
    .vcAblgBtn.btn-danger {
      border-color: transparent;
    }

    .vcAblgBtn.btn-primary {
      background: #0d6efd;
      color: #ffffff;
    }

    .vcAblgBtn.btn-success {
      background: #198754;
      color: #ffffff;
    }

    .vcAblgBtn.btn-warning {
      background: #f59e0b;
      color: #0f172a;
    }

    .vcAblgBtn.btn-danger {
      background: #dc3545;
      color: #ffffff;
    }

    .vcAblgGrid {
      display: grid;
      grid-template-columns: repeat(5, minmax(0, 1fr));
      gap: 14px;
    }

    .vcAblgStatCard {
      padding: 16px;
      display: grid;
      gap: 8px;
    }

    .vcAblgStatLabel {
      margin: 0;
      color: #64748b;
      font-size: 10px;
      font-weight: 700;
      letter-spacing: 0.1em;
      text-transform: uppercase;
    }

    .vcAblgStatValue {
      margin: 0;
      color: #0f172a;
      font-size: 28px;
      font-weight: 700;
      line-height: 1;
    }

    .vcAblgFilters {
      margin-top: 14px;
    }

    .vcAblgInput,
    .vcAblgSelect {
      width: 100%;
      min-height: 44px;
      padding: 10px 14px;
      border: 1px solid #d6e1ec;
      border-radius: 14px;
      background: #fbfdff;
      color: #0f172a;
      font-size: 13px;
      outline: none;
      transition: 0.18s ease;
    }

    .vcAblgInput:focus,
    .vcAblgSelect:focus {
      border-color: #0ea5e9;
      box-shadow: 0 0 0 4px rgba(14, 165, 233, 0.10);
    }

    .vcAblgFilters .vcAblgInput {
      flex: 1 1 320px;
    }

    .vcAblgFilters .vcAblgSelect {
      flex: 0 0 220px;
    }

    .vcAblgPostGrid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(320px, 1fr));
      gap: 16px;
    }

    .vcAblgPostCard {
      padding: 16px;
      display: grid;
      gap: 12px;
      align-content: start;
    }

    .vcAblgPostHead,
    .vcAblgCardMeta {
      display: flex;
      align-items: flex-start;
      justify-content: space-between;
      gap: 10px;
      flex-wrap: wrap;
    }

    .vcAblgPostTitle {
      margin: 0;
      color: #0f172a;
      font-size: 17px;
      font-weight: 700;
      line-height: 1.45;
      word-break: break-word;
    }

    .vcAblgPostText {
      margin: 0;
      color: #475569;
      font-size: 13px;
      line-height: 1.75;
      min-height: 84px;
      word-break: break-word;
    }

    .vcAblgPostFigure {
      position: relative;
      display: flex;
      align-items: center;
      justify-content: center;
      width: 100%;
      aspect-ratio: 16 / 10;
      padding: 16px;
      border: 1px solid #e2ebf5;
      border-radius: 18px;
      background: linear-gradient(180deg, #f8fbff 0%, #eef4fb 100%);
      overflow: hidden;
    }

    .vcAblgPostFigure.is-empty::before {
      content: "No featured image";
      color: #94a3b8;
      font-size: 12px;
      font-weight: 700;
      letter-spacing: 0.04em;
      text-transform: uppercase;
    }

    .vcAblgPostImage {
      width: 100%;
      height: 100%;
      display: block;
      object-fit: contain;
      object-position: center;
    }

    .vcAblgBadgeRow {
      display: flex;
      align-items: center;
      gap: 8px;
      flex-wrap: wrap;
    }

    .vcAblgBadge {
      display: inline-flex;
      align-items: center;
      justify-content: center;
      min-height: 24px;
      padding: 0 10px;
      border-radius: 999px;
      font-size: 11px;
      font-weight: 700;
      text-transform: capitalize;
    }

    .vcAblgBadge.is-draft {
      background: rgba(148, 163, 184, 0.16);
      color: #475569;
    }

    .vcAblgBadge.is-scheduled {
      background: rgba(245, 158, 11, 0.18);
      color: #b45309;
    }

    .vcAblgBadge.is-published {
      background: rgba(34, 197, 94, 0.14);
      color: #15803d;
    }

    .vcAblgBadge.is-archived {
      background: rgba(239, 68, 68, 0.12);
      color: #b91c1c;
    }

    .vcAblgBadge.is-author {
      background: rgba(14, 165, 233, 0.14);
      color: #0c4a6e;
    }

    .vcAblgBadge.is-category {
      background: rgba(99, 102, 241, 0.14);
      color: #4338ca;
    }

    .vcAblgBadge.is-updated {
      background: rgba(16, 185, 129, 0.14);
      color: #047857;
    }

    .vcAblgBadge.is-timing {
      background: rgba(245, 158, 11, 0.16);
      color: #b45309;
    }

    .vcAblgEmpty {
      margin: 0;
      padding: 28px;
      border: 1px dashed #d7e4ef;
      border-radius: 18px;
      background: #f8fbff;
      color: #64748b;
      font-size: 13px;
      line-height: 1.75;
      text-align: center;
    }

    .vcAblgPostActions .vcAblgBtn {
      min-width: 0;
    }

    .vcAblgSwalPopup {
      width: min(28rem, calc(100vw - 24px));
      border-radius: 18px;
      padding: 1.1rem;
    }

    .vcAblgSwalTitle {
      font-size: 18px;
      line-height: 1.3;
      font-weight: 700;
    }

    .vcAblgSwalText {
      font-size: 13px;
      line-height: 1.6;
    }

    .vcAblgSwalBtn {
      min-width: 100px;
      min-height: 40px;
      margin: 0 4px;
      border: none;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      color: #ffffff;
      cursor: pointer;
    }

    .vcAblgSwalBtn.swal-cancel {
      background: #64748b;
    }

    .vcAblgSwalBtn.swal-confirm {
      background: #0d6efd;
    }

    @media (max-width: 1399px) {
      .vcAblgGrid {
        grid-template-columns: repeat(3, minmax(0, 1fr));
      }
    }

    @media (max-width: 991px) {
      .vcAblgGrid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
      }
    }

    @media (max-width: 767px) {
      .vcAblgToolbar,
      .vcAblgFilters,
      .vcAblgPostActions {
        width: 100%;
      }

      .vcAblgBtn {
        width: 100%;
      }

      .vcAblgGrid,
      .vcAblgPostGrid {
        grid-template-columns: minmax(0, 1fr);
      }

      .vcAblgFilters .vcAblgSelect {
        flex-basis: 100%;
      }
    }
  </style>
</head>

<body class="vcAblgPage">
  <div class="container-scroller">
    <?php require_once '../../vc-includes/vc-h.php'; ?>

    <div class="container-fluid page-body-wrapper">
      <?php require_once '../../vc-includes/vc-sb.php'; ?>

      <div class="main-panel">
        <div class="content-wrapper"><br>
          <div class="vcAblgShell">
            <section class="vcAblgTop">
              <div>
                <h1 class="vcAblgTitle">Manage Blogs</h1>
                <p class="vcAblgCopy">Filter all blog posts from one screen and manage draft, scheduled, published, or archived entries. Use edit when you need to update content, SEO, or schedule timing.</p>
              </div>

              <div class="vcAblgToolbar">
                <a href="ublg.php" class="vcAblgBtn btn btn-primary">
                  <svg viewBox="0 0 24 24" class="vcAblgBtnIcon" aria-hidden="true">
                    <path d="M12 5v14"></path>
                    <path d="M5 12h14"></path>
                  </svg>
                  New Blog Post
                </a>
                <button type="button" class="vcAblgBtn" id="vcAblgReloadBtn">
                  <svg viewBox="0 0 24 24" class="vcAblgBtnIcon" aria-hidden="true">
                    <path d="M3 7v6h6"></path>
                    <path d="M3 13a9 9 0 1 0 3-6.7L3 9"></path>
                  </svg>
                  Reload
                </button>
              </div>
            </section>

            <section class="vcAblgSection">
              <div>
                <h2 class="vcAblgSectionTitle">Overview</h2>
              </div><br>

              <div class="vcAblgGrid">
                <article class="vcAblgStatCard">
                  <p class="vcAblgStatLabel">Total Posts</p>
                  <p class="vcAblgStatValue" id="vcAblgStatTotal">0</p>
                </article>
                <article class="vcAblgStatCard">
                  <p class="vcAblgStatLabel">Published</p>
                  <p class="vcAblgStatValue" id="vcAblgStatPublished">0</p>
                </article>
                <article class="vcAblgStatCard">
                  <p class="vcAblgStatLabel">Drafts</p>
                  <p class="vcAblgStatValue" id="vcAblgStatDraft">0</p>
                </article>
                <article class="vcAblgStatCard">
                  <p class="vcAblgStatLabel">Scheduled</p>
                  <p class="vcAblgStatValue" id="vcAblgStatScheduled">0</p>
                </article>
                <article class="vcAblgStatCard">
                  <p class="vcAblgStatLabel">Archived</p>
                  <p class="vcAblgStatValue" id="vcAblgStatArchived">0</p>
                </article>
              </div>
            </section>

            <section class="vcAblgSection">
              <div>
                <h2 class="vcAblgSectionTitle">Filters</h2>
                <p class="vcAblgSectionCopy">Search by title, slug, category, author, or tags. Filter by workflow status to narrow the list.</p>
              </div>

              <div class="vcAblgFilters">
                <input type="text" class="vcAblgInput" id="vcAblgSearch" placeholder="Search posts by title, slug, category, author, or tag">
                <select class="vcAblgSelect" id="vcAblgStatusFilter">
                  <option value="all">All statuses</option>
                  <option value="draft">Draft</option>
                  <option value="scheduled">Scheduled</option>
                  <option value="published">Published</option>
                  <option value="archived">Archived</option>
                </select>
              </div>
            </section>

            <section class="vcAblgSection">
              <div>
                <h2 class="vcAblgSectionTitle">Posts</h2>
                <p class="vcAblgSectionCopy" id="vcAblgSummary">Loading blog posts...</p>
              </div>

              <div class="vcAblgPostGrid" id="vcAblgPostGrid">
                <p class="vcAblgEmpty">Loading blog posts...</p>
              </div>
            </section>
          </div>
        </div>

        <?php require_once '../../vc-includes/vc-f.php'; ?>
      </div>
    </div>
  </div>

  <?php require_once '../../vc-includes/vc-fLnk.php'; ?>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  <script>
    (function () {
      const reloadButton = document.getElementById('vcAblgReloadBtn');
      const searchInput = document.getElementById('vcAblgSearch');
      const statusFilter = document.getElementById('vcAblgStatusFilter');
      const postGrid = document.getElementById('vcAblgPostGrid');
      const summary = document.getElementById('vcAblgSummary');
      const statTotal = document.getElementById('vcAblgStatTotal');
      const statPublished = document.getElementById('vcAblgStatPublished');
      const statDraft = document.getElementById('vcAblgStatDraft');
      const statScheduled = document.getElementById('vcAblgStatScheduled');
      const statArchived = document.getElementById('vcAblgStatArchived');

      const state = {
        loading: false,
        processing: false,
        posts: [],
        uploadBaseUrl: '/assets/img/blog/',
        stats: {
          total: 0,
          published: 0,
          draft: 0,
          scheduled: 0,
          archived: 0
        }
      };

      function escapeHtml(value) {
        return String(value == null ? '' : value)
          .replace(/&/g, '&amp;')
          .replace(/</g, '&lt;')
          .replace(/>/g, '&gt;')
          .replace(/"/g, '&quot;')
          .replace(/'/g, '&#039;');
      }

      function normalizeText(value) {
        return String(value || '').replace(/\r\n?/g, '\n').trim();
      }

      function swalBase(options) {
        if (!window.Swal || typeof window.Swal.fire !== 'function') {
          return Promise.resolve({ isConfirmed: false });
        }

        return window.Swal.fire(Object.assign({
          width: '28rem',
          buttonsStyling: false,
          customClass: {
            popup: 'vcAblgSwalPopup',
            title: 'vcAblgSwalTitle',
            htmlContainer: 'vcAblgSwalText',
            confirmButton: 'vcAblgSwalBtn swal-confirm',
            cancelButton: 'vcAblgSwalBtn swal-cancel'
          }
        }, options || {}));
      }

      function showSwal(message, tone, title) {
        const text = String(message || '').trim();
        if (text === '') {
          return Promise.resolve();
        }

        let icon = 'info';
        if (tone === 'success') {
          icon = 'success';
        } else if (tone === 'warning') {
          icon = 'warning';
        } else if (tone === 'error') {
          icon = 'error';
        }

        return swalBase({
          title: title || (tone === 'error' ? 'Action Failed' : 'Done'),
          text: text,
          icon: icon,
          confirmButtonText: 'OK'
        });
      }

      function statusBadgeClass(status) {
        switch (String(status || '').toLowerCase()) {
          case 'published':
            return 'is-published';
          case 'scheduled':
            return 'is-scheduled';
          case 'archived':
            return 'is-archived';
          default:
            return 'is-draft';
        }
      }

      function refreshButtons() {
        reloadButton.disabled = state.loading || state.processing;
      }

      function resolveImageUrl(value) {
        const raw = normalizeText(value);
        const uploadBase = String(state.uploadBaseUrl || '/assets/img/blog/').replace(/\/+$/, '');
        if (raw === '') {
          return '';
        }

        if (raw.indexOf('/assets/img/blog/') === 0) {
          return raw;
        }

        const match = raw.match(/\/assets\/img\/blog\/([^?#]+)(\?[^#]*)?$/i);
        if (match) {
          return uploadBase + '/' + String(match[1] || '').replace(/^\/+/, '') + (match[2] || '');
        }

        return raw;
      }

      function formatDateOnly(value) {
        const raw = normalizeText(value);
        if (raw === '') {
          return '';
        }

        let normalized = raw;
        if (/^\d{4}-\d{2}-\d{2}( \d{2}:\d{2}:\d{2})?$/.test(raw)) {
          normalized = raw.replace(' ', 'T');
        }

        const date = new Date(normalized);
        if (!Number.isNaN(date.getTime())) {
          return new Intl.DateTimeFormat('en-GB', {
            day: '2-digit',
            month: 'short',
            year: 'numeric'
          }).format(date);
        }

        const leadingDate = raw.match(/^(\d{1,2}\s+[A-Za-z]{3}\s+\d{4})/);
        if (leadingDate) {
          return leadingDate[1];
        }

        return raw.split(',')[0].trim();
      }

      function request(action, options) {
        const settings = Object.assign({
          method: 'GET',
          body: null,
          query: {}
        }, options || {});

        const url = new URL('ublg.php', window.location.href);
        url.search = '';
        url.searchParams.set('action', action);

        Object.keys(settings.query || {}).forEach(function (key) {
          if (settings.query[key] == null || settings.query[key] === '') {
            return;
          }
          url.searchParams.set(key, String(settings.query[key]));
        });

        const fetchOptions = {
          method: settings.method
        };

        if (settings.body) {
          fetchOptions.headers = { 'Content-Type': 'application/json' };
          fetchOptions.body = JSON.stringify(settings.body);
        }

        return fetch(url.toString(), fetchOptions)
          .then(function (response) {
            return response.text().then(function (raw) {
              let data = null;
              try {
                data = raw === '' ? null : JSON.parse(raw);
              } catch (error) {
                const plain = raw
                  .replace(/<script[\s\S]*?<\/script>/gi, ' ')
                  .replace(/<style[\s\S]*?<\/style>/gi, ' ')
                  .replace(/<[^>]+>/g, ' ')
                  .replace(/\s+/g, ' ')
                  .trim();
                throw new Error(plain || 'Request failed.');
              }

              if (!response.ok || !data || !data.ok) {
                throw new Error(data && data.message ? data.message : 'Request failed.');
              }

              return data;
            });
          })
          .catch(function (error) {
            if (error instanceof Error) {
              throw error;
            }

            throw new Error('Blog manager request could not be completed.');
          });
      }

      function renderStats() {
        const stats = state.stats || {};
        statTotal.textContent = String(stats.total || 0);
        statPublished.textContent = String(stats.published || 0);
        statDraft.textContent = String(stats.draft || 0);
        statScheduled.textContent = String(stats.scheduled || 0);
        statArchived.textContent = String(stats.archived || 0);
      }

      function filteredPosts() {
        const query = normalizeText(searchInput.value).toLowerCase();
        const status = String(statusFilter.value || 'all').toLowerCase();

        return state.posts.filter(function (post) {
          const postStatus = String(post.status || '').toLowerCase();
          if (status !== 'all' && postStatus !== status) {
            return false;
          }

          if (query === '') {
            return true;
          }

          const haystack = [
            post.title,
            post.slug,
            post.category_name,
            post.tags_csv,
            post.author_name,
            post.excerpt
          ].join(' ').toLowerCase();

          return haystack.indexOf(query) !== -1;
        });
      }

      function timingBadge(post) {
        if (String(post.status || '').toLowerCase() === 'scheduled') {
          const scheduledDate = formatDateOnly(post.scheduled_at || post.human_scheduled_at);
          if (scheduledDate !== '') {
            return '<span class="vcAblgBadge is-timing">Scheduled ' + escapeHtml(scheduledDate) + '</span>';
          }
        }

        if (String(post.status || '').toLowerCase() === 'published') {
          const publishedDate = formatDateOnly(post.published_at || post.human_published_at);
          if (publishedDate !== '') {
            return '<span class="vcAblgBadge is-timing">Published ' + escapeHtml(publishedDate) + '</span>';
          }
        }

        return '';
      }

      function renderPosts() {
        const posts = filteredPosts();

        if (summary) {
          summary.textContent = posts.length + ' post' + (posts.length === 1 ? '' : 's') + ' matched the current filters.';
        }

        if (!posts.length) {
          postGrid.innerHTML = '<p class="vcAblgEmpty">No blog posts matched the current filters. Use "New Blog Post" to create one.</p>';
          return;
        }

        postGrid.innerHTML = posts.map(function (post) {
          const isArchived = String(post.status || '').toLowerCase() === 'archived';
          const excerpt = normalizeText(post.excerpt) || 'No excerpt has been added yet.';
          const imageUrl = resolveImageUrl(post.featured_image || '');
          const authorName = normalizeText(post.author_name) || 'Admin';
          const categoryName = normalizeText(post.category_name) || 'Uncategorized';
          const updatedDate = formatDateOnly(post.updated_at || post.human_updated_at) || '-';
          const timing = timingBadge(post);

          return '' +
            '<article class="vcAblgPostCard" data-post-id="' + escapeHtml(String(post.id || 0)) + '">' +
              '<div class="vcAblgPostFigure' + (imageUrl === '' ? ' is-empty' : '') + '">' +
                (imageUrl !== ''
                  ? '<img src="' + escapeHtml(imageUrl) + '" alt="' + escapeHtml(post.title || 'Featured image') + '" class="vcAblgPostImage" loading="lazy">'
                  : '') +
              '</div>' +
              '<div class="vcAblgPostHead">' +
                '<h3 class="vcAblgPostTitle">' + escapeHtml(post.title || 'Untitled blog post') + '</h3>' +
              '</div>' +
              '<div class="vcAblgBadgeRow">' +
                '<span class="vcAblgBadge ' + statusBadgeClass(post.status) + '">' + escapeHtml(post.status_label || post.status || 'draft') + '</span>' +
                '<span class="vcAblgBadge is-author">' + escapeHtml(authorName) + '</span>' +
                '<span class="vcAblgBadge is-category">' + escapeHtml(categoryName) + '</span>' +
                '<span class="vcAblgBadge is-updated">Updated ' + escapeHtml(updatedDate) + '</span>' +
                timing +
              '</div>' +
              '<p class="vcAblgPostText">' + escapeHtml(excerpt) + '</p>' +
              '<div class="vcAblgCardFoot">' +
                '<div class="vcAblgPostActions">' +
                  '<button type="button" class="vcAblgBtn btn btn-primary" data-post-action="edit">' +
                    '<svg viewBox="0 0 24 24" class="vcAblgBtnIcon" aria-hidden="true"><path d="M12 20h9"></path><path d="M16.5 3.5a2.1 2.1 0 0 1 3 3L7 19l-4 1 1-4Z"></path></svg>' +
                    'Edit / Schedule' +
                  '</button>' +
                  '<button type="button" class="vcAblgBtn btn btn-warning" data-post-action="archive"' + (isArchived ? ' disabled' : '') + '>' +
                    '<svg viewBox="0 0 24 24" class="vcAblgBtnIcon" aria-hidden="true"><path d="M21 8v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8"></path><path d="M1 3h22v5H1z"></path><path d="M10 12h4"></path></svg>' +
                    'Archive' +
                  '</button>' +
                  '<button type="button" class="vcAblgBtn btn btn-danger" data-post-action="delete">' +
                    '<svg viewBox="0 0 24 24" class="vcAblgBtnIcon" aria-hidden="true"><path d="M3 6h18"></path><path d="M8 6V4h8v2"></path><path d="M19 6l-1 14H6L5 6"></path><path d="M10 11v6"></path><path d="M14 11v6"></path></svg>' +
                    'Delete' +
                  '</button>' +
                '</div>' +
              '</div>' +
            '</article>';
        }).join('');
      }

      function applyLoadData(data) {
        state.posts = Array.isArray(data && data.posts) ? data.posts : [];
        state.stats = data && data.stats ? data.stats : state.stats;
        state.uploadBaseUrl = String(data && data.blog_upload_url ? data.blog_upload_url : state.uploadBaseUrl);
        renderStats();
        renderPosts();
      }

      function loadManager() {
        state.loading = true;
        refreshButtons();

        request('load')
          .then(function (response) {
            applyLoadData(response.data || {});
          })
          .catch(function (error) {
            postGrid.innerHTML = '<p class="vcAblgEmpty">' + escapeHtml(error.message || 'Blog posts could not be loaded.') + '</p>';
            if (summary) {
              summary.textContent = 'Blog posts could not be loaded.';
            }
            showSwal(error.message || 'Blog posts could not be loaded.', 'error');
          })
          .finally(function () {
            state.loading = false;
            refreshButtons();
          });
      }

      function editPost(postId) {
        window.location.href = 'ublg.php?post_id=' + encodeURIComponent(String(postId));
      }

      function performPostAction(action, postId, successMessage) {
        state.processing = true;
        refreshButtons();

        request(action, {
          method: 'POST',
          body: {
            post_id: postId
          }
        })
          .then(function (response) {
            const data = response.data || {};
            if (data.posts) {
              state.posts = data.posts;
            }
            if (data.stats) {
              state.stats = data.stats;
            }

            renderStats();
            renderPosts();
            showSwal(successMessage || response.message || 'Action completed successfully.', 'success');
          })
          .catch(function (error) {
            showSwal(error.message || 'Action could not be completed.', 'error');
          })
          .finally(function () {
            state.processing = false;
            refreshButtons();
          });
      }

      function archivePost(postId) {
        swalBase({
          title: 'Archive This Post?',
          text: 'The post will remain available in the manager and can still be edited later.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Archive Post',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        }).then(function (result) {
          if (!result || !result.isConfirmed) {
            return;
          }

          performPostAction('archive', postId, 'Blog post archived successfully.');
        });
      }

      function deletePost(postId) {
        swalBase({
          title: 'Delete This Post?',
          text: 'This permanently removes the selected blog post.',
          icon: 'warning',
          showCancelButton: true,
          confirmButtonText: 'Delete Post',
          cancelButtonText: 'Cancel',
          reverseButtons: true,
          focusCancel: true
        }).then(function (result) {
          if (!result || !result.isConfirmed) {
            return;
          }

          performPostAction('delete', postId, 'Blog post deleted successfully.');
        });
      }

      searchInput.addEventListener('input', renderPosts);
      statusFilter.addEventListener('change', renderPosts);

      reloadButton.addEventListener('click', function () {
        loadManager();
      });

      postGrid.addEventListener('click', function (event) {
        const button = event.target.closest('[data-post-action]');
        const card = event.target.closest('[data-post-id]');
        if (!button || !card) {
          return;
        }

        const postId = Number(card.getAttribute('data-post-id') || 0);
        if (postId < 1) {
          return;
        }

        const action = String(button.getAttribute('data-post-action') || '');
        if (action === 'edit') {
          editPost(postId);
          return;
        }

        if (action === 'archive') {
          archivePost(postId);
          return;
        }

        if (action === 'delete') {
          deletePost(postId);
        }
      });

      loadManager();
    })();
  </script>
</body>

</html>
