<?php
declare(strict_types=1);

if (!defined('VC_SECURE')) {
    define('VC_SECURE', true);
}

require_once __DIR__ . '/../vc-secure/vc-auth.php';

$vcDshBcUser = vc_admin_current_user();
$vcDashboardShortcuts = array_filter(
    array(
        array(
            'label' => 'Analytics',
            'href' => vc_admin_route_url('aly/aaly'),
            'icon' => 'typcn typcn-chart-pie-outline',
            'permissions' => array('analytics'),
        ),
        array(
            'label' => 'Forms',
            'href' => vc_admin_route_url('frm/ba'),
            'icon' => 'typcn typcn-clipboard',
            'permissions' => array(
                'forms_book_appointment',
                'forms_quick_service',
                'forms_contact_us',
                'forms_seo_audit',
                'forms_job_applications',
                'forms_newsletter',
            ),
        ),
        array(
            'label' => 'SEO',
            'href' => vc_admin_route_url('seo/snp/asnip'),
            'icon' => 'typcn typcn-zoom-outline',
            'permissions' => array(
                'seo_snippets',
                'seo_metas',
                'seo_schema',
                'seo_robots',
                'seo_sitemap',
                'seo_images',
            ),
        ),
        array(
            'label' => 'Blog',
            'href' => vc_admin_route_url('blg/ublg'),
            'icon' => 'typcn typcn-news',
            'permissions' => array('blog_upload', 'blog_manage'),
        ),
    ),
    static function (array $shortcut) use ($vcDshBcUser): bool {
        return vc_admin_user_can_any((array) ($shortcut['permissions'] ?? array()), $vcDshBcUser);
    }
);
?>
    <nav class="navbar-breadcrumb col-xl-12 col-12 d-flex flex-row p-0" style="background: #00aeef;">
      <div class="navbar-links-wrapper d-flex align-items-stretch">
        <?php foreach ($vcDashboardShortcuts as $vcDashboardShortcut): ?>
        <div class="nav-link">
          <a
            href="<?php echo htmlspecialchars($vcDashboardShortcut['href'], ENT_QUOTES, 'UTF-8'); ?>"
            title="<?php echo htmlspecialchars($vcDashboardShortcut['label'], ENT_QUOTES, 'UTF-8'); ?>"
            aria-label="<?php echo htmlspecialchars($vcDashboardShortcut['label'], ENT_QUOTES, 'UTF-8'); ?>"
          >
            <i class="<?php echo htmlspecialchars($vcDashboardShortcut['icon'], ENT_QUOTES, 'UTF-8'); ?>"></i>
          </a>
        </div>
        <?php endforeach; ?>
      </div>
      <div class="navbar-menu-wrapper d-flex align-items-center justify-content-end">
        <ul class="navbar-nav mr-lg-2">
          <li class="nav-item ml-0">
            <h4 class="mb-0">Dashboard</h4>
          </li>
        </ul>
        <ul class="navbar-nav navbar-nav-right">
          <li class="nav-item nav-search d-none d-md-block mr-0">
            <div class="akDshBc-search-wrap">
              <div class="input-group">
                <input
                  type="text"
                  class="form-control"
                  id="akDshBcSidebarSearchInput"
                  placeholder="Search..."
                  aria-label="search"
                  aria-describedby="akDshBcSidebarSearchButton"
                >
                <div class="input-group-prepend">
                  <span
                    class="input-group-text akDshBc-search-trigger"
                    id="akDshBcSidebarSearchButton"
                    role="button"
                    tabindex="0"
                    aria-label="Search"
                  >
                    <i class="typcn typcn-zoom"></i>
                  </span>
                </div>
              </div>
              <div class="akDshBc-search-results" id="akDshBcSidebarSearchResults" hidden></div>
            </div>
          </li>
        </ul>
      </div>
    </nav>
    <style>
      .akDshBc-search-wrap {
        position: relative;
      }

      .akDshBc-search-trigger {
        cursor: pointer;
      }

      .akDshBc-search-trigger:focus {
        outline: none;
        box-shadow: none;
      }

      .akDshBc-search-results {
        position: absolute;
        top: calc(100% + 10px);
        left: 0;
        right: 0;
        z-index: 1080;
        padding: 8px;
        background: #ffffff;
        border-radius: 14px;
        box-shadow: 0 18px 40px rgba(15, 23, 42, 0.18);
      }

      .akDshBc-search-result-link,
      .akDshBc-search-result-empty {
        display: block;
        padding: 10px 12px;
        border-radius: 10px;
      }

      .akDshBc-search-result-link {
        color: #1f2a44;
        text-decoration: none;
      }

      .akDshBc-search-result-link:hover,
      .akDshBc-search-result-link:focus {
        background: #f3f7ff;
        color: #2453ff;
        text-decoration: none;
      }

      .akDshBc-search-result-title {
        display: block;
        font-size: 13px;
        font-weight: 600;
        line-height: 1.35;
      }

      .akDshBc-search-result-path {
        display: block;
        margin-top: 2px;
        color: #7b879c;
        font-size: 11px;
        line-height: 1.35;
      }

      .akDshBc-search-result-empty {
        color: #7b879c;
        font-size: 12px;
      }
    </style>
    <script>
      (function () {
        var searchInput = document.getElementById('akDshBcSidebarSearchInput');
        var searchResults = document.getElementById('akDshBcSidebarSearchResults');
        var searchTrigger = document.getElementById('akDshBcSidebarSearchButton');
        var sidebar = document.getElementById('sidebar');

        if (!searchInput || !searchResults || !searchTrigger || !sidebar) {
          return;
        }

        function normalizeSearchText(value) {
          return value.replace(/\s+/g, ' ').trim().toLowerCase();
        }

        function escapeHtml(value) {
          return value
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
        }

        function getSidebarEntries() {
          var entries = [];
          var sidebarNav = sidebar.querySelector('.nav');

          if (!sidebarNav) {
            return entries;
          }

          Array.prototype.forEach.call(sidebarNav.children, function (navItem) {
            if (!navItem.classList.contains('nav-item')) {
              return;
            }

            var primaryLink = navItem.querySelector('.nav-link');

            if (!primaryLink) {
              return;
            }

            var primaryTitleElement = primaryLink.querySelector('.menu-title');
            var primaryTitle = primaryTitleElement ? primaryTitleElement.textContent.trim() : primaryLink.textContent.trim();
            var primaryHref = primaryLink.getAttribute('href') || '';
            var collapseWrap = navItem.querySelector('.collapse');
            var subLinks = collapseWrap ? collapseWrap.querySelectorAll('.sub-menu .nav-link') : [];

            if (subLinks.length) {
              Array.prototype.forEach.call(subLinks, function (subLink) {
                var childTitle = subLink.textContent.trim();
                var childHref = subLink.getAttribute('href') || '';

                if (!childHref || childHref === '#') {
                  return;
                }

                entries.push({
                  title: childTitle,
                  path: primaryTitle + ' / ' + childTitle,
                  href: childHref,
                  searchableText: normalizeSearchText(primaryTitle + ' ' + childTitle)
                });
              });

              return;
            }

            if (!primaryHref || primaryHref === '#') {
              return;
            }

            entries.push({
              title: primaryTitle,
              path: primaryTitle,
              href: primaryHref,
              searchableText: normalizeSearchText(primaryTitle)
            });
          });

          return entries;
        }

        var sidebarEntries = getSidebarEntries();

        function renderSearchResults(matches) {
          if (!matches.length) {
            searchResults.innerHTML = '<div class="akDshBc-search-result-empty">No sidebar result found.</div>';
            searchResults.hidden = false;
            return;
          }

          searchResults.innerHTML = matches.map(function (match) {
            return (
              '<a class="akDshBc-search-result-link" href="' + escapeHtml(match.href) + '">' +
                '<span class="akDshBc-search-result-title">' + escapeHtml(match.title) + '</span>' +
                '<span class="akDshBc-search-result-path">' + escapeHtml(match.path) + '</span>' +
              '</a>'
            );
          }).join('');

          searchResults.hidden = false;
        }

        function findMatches(query) {
          var normalizedQuery = normalizeSearchText(query);

          if (!normalizedQuery) {
            return [];
          }

          return sidebarEntries
            .filter(function (entry) {
              return normalizedQuery.split(' ').every(function (part) {
                return entry.searchableText.indexOf(part) !== -1;
              });
            })
            .slice(0, 8);
        }

        function hideSearchResults() {
          searchResults.hidden = true;
          searchResults.innerHTML = '';
        }

        function updateSearchResults() {
          var matches = findMatches(searchInput.value);

          if (!searchInput.value.trim()) {
            hideSearchResults();
            return matches;
          }

          renderSearchResults(matches);
          return matches;
        }

        searchInput.addEventListener('input', function () {
          updateSearchResults();
        });

        searchInput.addEventListener('focus', function () {
          if (searchInput.value.trim()) {
            updateSearchResults();
          }
        });

        function goToFirstMatch() {
          var matches = updateSearchResults();

          if (matches.length) {
            window.location.href = matches[0].href;
          }
        }

        searchInput.addEventListener('keydown', function (event) {
          if (event.key === 'Enter') {
            event.preventDefault();
            goToFirstMatch();
          }
        });

        searchTrigger.addEventListener('click', function () {
          goToFirstMatch();
        });

        searchTrigger.addEventListener('keydown', function (event) {
          if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            goToFirstMatch();
          }
        });

        searchResults.addEventListener('click', function (event) {
          var resultLink = event.target.closest('.akDshBc-search-result-link');

          if (!resultLink) {
            return;
          }

          hideSearchResults();
        });

        document.addEventListener('click', function (event) {
          if (!searchInput.contains(event.target) && !searchTrigger.contains(event.target) && !searchResults.contains(event.target)) {
            hideSearchResults();
          }
        });
      })();
    </script>
