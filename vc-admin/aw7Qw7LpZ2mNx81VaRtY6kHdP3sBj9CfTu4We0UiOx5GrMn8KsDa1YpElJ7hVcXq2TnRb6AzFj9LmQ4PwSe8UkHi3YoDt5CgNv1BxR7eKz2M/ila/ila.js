/**
 * In-Line Visual Page Builder & Table View Controller
 * Matches exact Page Mapper structure and theme
 */

(function(window, document) {
    'use strict';

    const ILA = {
        apiEndpoint: 'ila-api.php',
        csrfToken: '',
        currentUser: null,
        isDeveloper: false,
        pages: [],
        currentPage: null,
        selectedElement: null,
        device: 'desktop',
        activeView: 'table', // 'table' | 'builder'
        isDirty: false,

        init: function(config) {
            this.csrfToken = config.csrfToken || '';
            this.currentUser = config.user || null;
            this.isDeveloper = !!(config.user && config.user.is_developer);

            this.bindEvents();
            this.loadPages();
            this.setupShortcuts();
        },

        // API Fetch Helper
        fetchApi: async function(action, options = {}) {
            let url = `${this.apiEndpoint}?action=${action}`;
            if (options.params) {
                const query = new URLSearchParams(options.params).toString();
                url += `&${query}`;
            }

            const fetchOptions = {
                method: options.method || 'GET',
                headers: {
                    'X-CSRF-TOKEN': this.csrfToken,
                    ...(options.headers || {})
                }
            };

            if (options.body) {
                if (options.body instanceof FormData) {
                    fetchOptions.body = options.body;
                } else {
                    fetchOptions.headers['Content-Type'] = 'application/json';
                    fetchOptions.body = JSON.stringify(options.body);
                }
            }

            const response = await fetch(url, fetchOptions);
            const data = await response.json();
            if (!response.ok || !data.ok) {
                throw new Error(data.message || 'API request failed');
            }
            return data;
        },

        // Load All Pages
        loadPages: async function() {
            try {
                const res = await this.fetchApi('list_pages');
                this.pages = res.pages || [];
                this.renderStats();
                this.renderTableRows();
            } catch (err) {
                this.showToast(err.message, 'error');
            }
        },

        // Render Statistics (Matches Total, Locked, Unlocked exactly)
        renderStats: function() {
            const total = this.pages.length;
            const locked = this.pages.filter(p => p.status === 'locked').length;
            const unlocked = total - locked;

            const totalEl = document.getElementById('ilaStatTotal');
            const lockedEl = document.getElementById('ilaStatLocked');
            const unlockedEl = document.getElementById('ilaStatUnlocked');

            if (totalEl) totalEl.textContent = total;
            if (lockedEl) lockedEl.textContent = locked;
            if (unlockedEl) unlockedEl.textContent = unlocked;
        },

        // Render Table Rows (Exact Page Mapper Structure)
        renderTableRows: function(filter = '') {
            const tbody = document.getElementById('ilaTableBody');
            if (!tbody) return;

            const cleanFilter = filter.toLowerCase().trim();
            const filtered = this.pages.filter(p => 
                p.name.toLowerCase().includes(cleanFilter) || 
                (p.seo && p.seo.toLowerCase().includes(cleanFilter)) ||
                (p.schema && p.schema.toLowerCase().includes(cleanFilter)) ||
                p.body_file.toLowerCase().includes(cleanFilter)
            );

            if (filtered.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="5" style="text-align:center; padding:40px 20px; color:#64748b;">
                            <strong style="display:block; font-size:15px; color:#0f172a; margin-bottom:4px;">No mapping rows found</strong>
                            Try adjusting your search criteria.
                        </td>
                    </tr>
                `;
                return;
            }

            tbody.innerHTML = filtered.map(p => `
                <tr data-file="${p.body_file}">
                    <!-- PAGE NAME -->
                    <td>
                        <div class="ila-field-display" title="${this.escapeHtml(p.name)}">
                            ${this.escapeHtml(p.name)}
                        </div>
                    </td>
                    <!-- SEO -->
                    <td>
                        <div class="ila-field-display ${p.seo ? '' : 'f-disabled'}" title="${this.escapeHtml(p.seo || 'No SEO file')}">
                            ${p.seo ? this.escapeHtml(p.seo) : '<span style="color:#94a3b8;">Not mapped</span>'}
                        </div>
                    </td>
                    <!-- SCHEMA -->
                    <td>
                        <div class="ila-field-display ${p.schema ? '' : 'f-disabled'}" title="${this.escapeHtml(p.schema || 'No Schema file')}">
                            ${p.schema ? this.escapeHtml(p.schema) : '<span style="color:#94a3b8;">Not mapped</span>'}
                        </div>
                    </td>
                    <!-- BODY -->
                    <td>
                        <div class="ila-field-display" style="font-weight:600; color:#083f88;" title="${this.escapeHtml(p.body_file)}">
                            ${this.escapeHtml(p.body_file)}
                        </div>
                    </td>
                    <!-- ACTION -->
                    <td>
                        <div class="ila-action-cell">
                            <!-- Status Lock Pill -->
                            <span class="ila-btn-table-action ${p.status === 'locked' ? 'btn-status-locked' : 'btn-status-unlocked'}" title="Status: ${p.status}">
                                <i class="typcn ${p.status === 'locked' ? 'typcn-lock-closed' : 'typcn-lock-open'}"></i>
                            </span>

                            <!-- Edit In Visual Builder Button -->
                            <button type="button" class="ila-btn-table-action btn-edit ila-btn-open-builder" data-file="${p.body_file}" title="Edit page in Visual Builder">
                                <i class="typcn typcn-edit"></i> Edit
                            </button>

                            <!-- Live Link View -->
                            ${p.live_url ? `
                            <a href="${p.live_url}" target="_blank" class="ila-btn-table-action btn-view" title="Open live published page">
                                <i class="typcn typcn-export"></i>
                            </a>` : ''}
                        </div>
                    </td>
                </tr>
            `).join('');

            // Click listener on Edit button
            tbody.querySelectorAll('.ila-btn-open-builder').forEach(btn => {
                btn.addEventListener('click', (e) => {
                    e.stopPropagation();
                    const file = btn.getAttribute('data-file');
                    const page = this.pages.find(p => p.body_file === file);
                    if (page) {
                        this.openBuilderForPage(page);
                    }
                });
            });
        },

        // Switch to Builder View
        openBuilderForPage: function(page) {
            this.activeView = 'builder';
            const tableView = document.getElementById('ilaTableView');
            const builderView = document.getElementById('ilaBuilderView');

            if (tableView) tableView.classList.add('hidden');
            if (builderView) builderView.classList.remove('hidden');

            this.selectPage(page);
        },

        // Switch back to Table View
        showTableView: function() {
            this.activeView = 'table';
            const tableView = document.getElementById('ilaTableView');
            const builderView = document.getElementById('ilaBuilderView');

            if (builderView) builderView.classList.add('hidden');
            if (tableView) tableView.classList.remove('hidden');

            this.renderTableRows();
        },

        selectPage: async function(page) {
            this.currentPage = page;
            this.updateTopBarPageInfo();
            this.showToast(`Loading ${page.name}...`);

            try {
                const res = await this.fetchApi('get_page', { params: { file: page.body_file } });
                const pageData = res.data;

                // Code Editor
                const codeTextarea = document.getElementById('ilaCodeEditor');
                if (codeTextarea) {
                    codeTextarea.value = pageData.raw_code;
                }

                // Iframe Preview
                const iframe = document.getElementById('ilaPreviewIframe');
                if (iframe) {
                    iframe.src = `${this.apiEndpoint}?action=preview_render&file=${encodeURIComponent(page.body_file)}`;
                }

                this.setDirty(false);
                this.renderBackupsList(pageData.backups || []);
            } catch (err) {
                this.showToast(err.message, 'error');
            }
        },

        updateTopBarPageInfo: function() {
            if (!this.currentPage) return;
            const titleEl = document.getElementById('ilaCurrentPageTitle');
            const subEl = document.getElementById('ilaCurrentPageSub');
            const liveBtn = document.getElementById('ilaLivePageBtn');

            if (titleEl) titleEl.textContent = this.currentPage.name;
            if (subEl) subEl.textContent = this.currentPage.body_file;
            if (liveBtn) {
                if (this.currentPage.live_url) {
                    liveBtn.href = this.currentPage.live_url;
                    liveBtn.style.display = 'inline-flex';
                } else {
                    liveBtn.style.display = 'none';
                }
            }
        },

        savePage: async function() {
            if (!this.currentPage) return;

            const saveBtn = document.getElementById('ilaSaveBtn');
            if (saveBtn) {
                saveBtn.disabled = true;
                saveBtn.innerHTML = '<i class="typcn typcn-arrow-sync"></i> Saving...';
            }

            try {
                let contentToSave = '';
                const codeEditor = document.getElementById('ilaCodeEditor');
                if (codeEditor) {
                    contentToSave = codeEditor.value;
                }

                const res = await this.fetchApi('save_page', {
                    method: 'POST',
                    body: {
                        file: this.currentPage.body_file,
                        content: contentToSave
                    }
                });

                this.setDirty(false);
                this.showToast(res.message || 'Saved successfully!', 'success');
                
                // Refresh backup list
                const pageRes = await this.fetchApi('get_page', { params: { file: this.currentPage.body_file } });
                this.renderBackupsList(pageRes.data.backups || []);
            } catch (err) {
                this.showToast(err.message, 'error');
            } finally {
                if (saveBtn) {
                    saveBtn.disabled = false;
                    saveBtn.innerHTML = '<i class="typcn typcn-cloud-storage"></i> Save Changes';
                }
            }
        },

        setDirty: function(dirty) {
            this.isDirty = dirty;
            const saveBtn = document.getElementById('ilaSaveBtn');
            if (saveBtn) {
                if (dirty) {
                    saveBtn.classList.add('btn-warning');
                    saveBtn.classList.remove('btn-primary');
                } else {
                    saveBtn.classList.add('btn-primary');
                    saveBtn.classList.remove('btn-warning');
                }
            }
        },

        // Element Selection in Visual Preview
        handleElementSelected: function(details) {
            this.selectedElement = details;
            if (!details) return;

            if (details.tag === 'img') {
                this.switchInspectorTab('image');
            } else if (['h1','h2','h3','h4','h5','h6','p','span','a','li','strong','em'].includes(details.tag)) {
                this.switchInspectorTab('content');
            } else {
                this.switchInspectorTab('style');
            }

            this.populateInspectorFields(details);
        },

        populateInspectorFields: function(details) {
            document.querySelectorAll('.ila-selected-tag-badge').forEach(b => {
                b.textContent = `<${details.tag}>`;
            });

            const textInput = document.getElementById('ilaContentText');
            if (textInput) textInput.value = details.innerHTML || '';

            const tagSelect = document.getElementById('ilaHeadingTagSelect');
            if (tagSelect && ['h1','h2','h3','h4','h5','h6','p','span','div'].includes(details.tag)) {
                tagSelect.value = details.tag;
            }

            const hrefInput = document.getElementById('ilaLinkHref');
            if (hrefInput) hrefInput.value = details.href || '';

            const imgThumb = document.getElementById('ilaImgPreviewThumb');
            const imgSrcInput = document.getElementById('ilaImgSrcInput');
            const imgAltInput = document.getElementById('ilaImgAltInput');
            const imgTitleInput = document.getElementById('ilaImgTitleInput');

            if (imgThumb) imgThumb.src = details.src || '';
            if (imgSrcInput) imgSrcInput.value = details.src || '';
            if (imgAltInput) imgAltInput.value = details.alt || '';
            if (imgTitleInput) imgTitleInput.value = details.title || '';

            const colorInput = document.getElementById('ilaTextColor');
            const bgColorInput = document.getElementById('ilaBgColor');
            const classInput = document.getElementById('ilaClassNames');

            if (colorInput && details.styles.color) colorInput.value = this.rgbToHex(details.styles.color);
            if (bgColorInput && details.styles.backgroundColor) bgColorInput.value = this.rgbToHex(details.styles.backgroundColor);
            if (classInput) classInput.value = details.className || '';
        },

        applyElementChanges: function(changes) {
            const iframe = document.getElementById('ilaPreviewIframe');
            if (iframe && iframe.contentWindow) {
                iframe.contentWindow.postMessage({
                    type: 'ILA_UPDATE_ELEMENT_ATTRS',
                    payload: changes
                }, '*');
                this.setDirty(true);
            }
        },

        // Media Browser & Upload
        openMediaBrowser: async function(folder = '') {
            const modal = document.getElementById('ilaMediaModal');
            if (!modal) return;
            modal.classList.add('active');

            try {
                const res = await this.fetchApi('browse_media', { params: { folder } });
                this.renderMediaBrowser(res.data);
            } catch (err) {
                this.showToast(err.message, 'error');
            }
        },

        renderMediaBrowser: function(data) {
            const folderList = document.getElementById('ilaMediaFolders');
            const grid = document.getElementById('ilaMediaGrid');

            if (folderList) {
                folderList.innerHTML = `
                    <div class="ila-folder-item ${data.current_path === '' ? 'active' : ''}" data-folder="">
                        <i class="typcn typcn-folder"></i> / (Root Gallery)
                    </div>
                    ${data.folders.map(f => `
                        <div class="ila-folder-item ${data.current_path === f.path ? 'active' : ''}" data-folder="${f.path}">
                            <i class="typcn typcn-folder"></i> ${f.name}
                        </div>
                    `).join('')}
                `;

                folderList.querySelectorAll('.ila-folder-item').forEach(item => {
                    item.addEventListener('click', () => {
                        this.openMediaBrowser(item.getAttribute('data-folder'));
                    });
                });
            }

            if (grid) {
                if (data.images.length === 0) {
                    grid.innerHTML = '<div style="grid-column:1/-1; text-align:center; padding:30px; color:#94a3b8;">No images in this folder</div>';
                    return;
                }

                grid.innerHTML = data.images.map(img => `
                    <div class="ila-media-card" data-url="${img.url}">
                        <img src="${img.url}" alt="${img.name}" loading="lazy" />
                        <span class="ila-media-card-name">${img.name}</span>
                    </div>
                `).join('');

                grid.querySelectorAll('.ila-media-card').forEach(card => {
                    card.addEventListener('click', () => {
                        const url = card.getAttribute('data-url');
                        this.selectMediaImage(url);
                    });
                });
            }
        },

        selectMediaImage: function(url) {
            const modal = document.getElementById('ilaMediaModal');
            if (modal) modal.classList.remove('active');

            const imgSrcInput = document.getElementById('ilaImgSrcInput');
            const imgThumb = document.getElementById('ilaImgPreviewThumb');
            if (imgSrcInput) imgSrcInput.value = url;
            if (imgThumb) imgThumb.src = url;

            this.applyElementChanges({ src: url });
            this.showToast('Image updated successfully!', 'success');
        },

        uploadLocalImage: async function(file) {
            if (!file) return;

            const formData = new FormData();
            formData.append('image', file);
            formData.append('csrf_token', this.csrfToken);

            this.showToast('Uploading image...', 'info');

            try {
                const res = await this.fetchApi('upload_image', {
                    method: 'POST',
                    body: formData
                });

                const uploadedUrl = res.data.url;
                this.selectMediaImage(uploadedUrl);
            } catch (err) {
                this.showToast(err.message, 'error');
            }
        },

        switchInspectorTab: function(tabName) {
            document.querySelectorAll('.ila-inspector-tab').forEach(t => {
                t.classList.toggle('active', t.getAttribute('data-tab') === tabName);
            });
            document.querySelectorAll('.ila-inspector-pane').forEach(p => {
                p.style.display = p.getAttribute('data-pane') === tabName ? 'flex' : 'none';
            });
        },

        toggleCodeDrawer: function() {
            const drawer = document.getElementById('ilaCodeDrawer');
            const btn = document.getElementById('ilaToggleDevCodeBtn');
            if (!drawer) return;

            drawer.classList.toggle('hidden');
            if (btn) btn.classList.toggle('active', !drawer.classList.contains('hidden'));
        },

        setViewportDevice: function(device) {
            this.device = device;
            document.querySelectorAll('.ila-device-btn').forEach(btn => {
                btn.classList.toggle('active', btn.getAttribute('data-device') === device);
            });

            const frameWrap = document.getElementById('ilaPreviewFrameWrap');
            if (frameWrap) {
                frameWrap.setAttribute('data-device', device);
            }
        },

        renderBackupsList: function(backups) {
            const listEl = document.getElementById('ilaBackupsList');
            if (!listEl) return;

            if (backups.length === 0) {
                listEl.innerHTML = '<div style="color:#94a3b8; font-size:12px; padding:8px 0;">No backup snapshots yet</div>';
                return;
            }

            listEl.innerHTML = backups.map(b => `
                <div style="display:flex; align-items:center; justify-content:space-between; padding:6px 0; border-bottom:1px solid #334155; font-size:11.5px;">
                    <div>
                        <div style="color:#f8fafc; font-weight:600;">${b.created_at}</div>
                        <div style="color:#94a3b8;">${(b.size / 1024).toFixed(1)} KB</div>
                    </div>
                    <button class="ila-btn-icon ila-btn-restore-backup" data-backup="${b.filename}" style="height:26px; padding:0 8px;">Restore</button>
                </div>
            `).join('');

            listEl.querySelectorAll('.ila-btn-restore-backup').forEach(btn => {
                btn.addEventListener('click', async () => {
                    const backupFile = btn.getAttribute('data-backup');
                    if (confirm('Are you sure you want to restore this snapshot?')) {
                        try {
                            const res = await this.fetchApi('restore_backup', {
                                method: 'POST',
                                body: {
                                    file: this.currentPage.body_file,
                                    backup_file: backupFile
                                }
                            });
                            this.selectPage(this.currentPage);
                            this.showToast(res.message, 'success');
                        } catch (err) {
                            this.showToast(err.message, 'error');
                        }
                    }
                });
            });
        },

        showToast: function(message, type = 'info') {
            let container = document.getElementById('ilaToastContainer');
            if (!container) {
                container = document.createElement('div');
                container.id = 'ilaToastContainer';
                container.className = 'ila-toast-container';
                document.body.appendChild(container);
            }

            const toast = document.createElement('div');
            toast.className = `ila-toast ${type}`;
            toast.innerHTML = `<span>${this.escapeHtml(message)}</span>`;
            container.appendChild(toast);

            setTimeout(() => {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(10px)';
                toast.style.transition = 'all 0.25s ease';
                setTimeout(() => toast.remove(), 250);
            }, 3500);
        },

        bindEvents: function() {
            // Main Search Input
            const mainSearch = document.getElementById('ilaMainSearchInput');
            if (mainSearch) {
                mainSearch.addEventListener('input', (e) => {
                    this.renderTableRows(e.target.value);
                });
            }

            // Refresh Button
            const refreshBtn = document.getElementById('ilaRefreshBtn');
            if (refreshBtn) {
                refreshBtn.addEventListener('click', () => {
                    this.loadPages();
                    this.showToast('Page list refreshed!', 'success');
                });
            }

            // Back to Table Button
            const backBtn = document.getElementById('ilaBackToTableBtn');
            if (backBtn) {
                backBtn.addEventListener('click', () => {
                    this.showTableView();
                });
            }

            // Save Button
            const saveBtn = document.getElementById('ilaSaveBtn');
            if (saveBtn) {
                saveBtn.addEventListener('click', () => this.savePage());
            }

            // Developer Code Toggle
            const toggleDevBtn = document.getElementById('ilaToggleDevCodeBtn');
            if (toggleDevBtn) {
                toggleDevBtn.addEventListener('click', () => this.toggleCodeDrawer());
            }

            // Device switches
            document.querySelectorAll('.ila-device-btn').forEach(btn => {
                btn.addEventListener('click', () => {
                    this.setViewportDevice(btn.getAttribute('data-device'));
                });
            });

            // Inspector Tabs
            document.querySelectorAll('.ila-inspector-tab').forEach(tab => {
                tab.addEventListener('click', () => {
                    this.switchInspectorTab(tab.getAttribute('data-tab'));
                });
            });

            // Content inputs
            const contentText = document.getElementById('ilaContentText');
            if (contentText) {
                contentText.addEventListener('input', (e) => {
                    this.applyElementChanges({ innerHTML: e.target.value });
                });
            }

            const linkHref = document.getElementById('ilaLinkHref');
            if (linkHref) {
                linkHref.addEventListener('input', (e) => {
                    this.applyElementChanges({ href: e.target.value });
                });
            }

            // Image inputs
            const imgSrc = document.getElementById('ilaImgSrcInput');
            if (imgSrc) {
                imgSrc.addEventListener('input', (e) => {
                    this.applyElementChanges({ src: e.target.value });
                });
            }

            const imgAlt = document.getElementById('ilaImgAltInput');
            if (imgAlt) {
                imgAlt.addEventListener('input', (e) => {
                    this.applyElementChanges({ alt: e.target.value });
                });
            }

            // Image Buttons
            const browseMediaBtn = document.getElementById('ilaBrowseMediaBtn');
            if (browseMediaBtn) {
                browseMediaBtn.addEventListener('click', () => this.openMediaBrowser(''));
            }

            const localUploadInput = document.getElementById('ilaLocalImgUpload');
            if (localUploadInput) {
                localUploadInput.addEventListener('change', (e) => {
                    if (e.target.files && e.target.files[0]) {
                        this.uploadLocalImage(e.target.files[0]);
                    }
                });
            }

            // Modal Close
            document.querySelectorAll('.ila-modal-close').forEach(btn => {
                btn.addEventListener('click', () => {
                    document.querySelectorAll('.ila-modal-backdrop').forEach(m => m.classList.remove('active'));
                });
            });

            // Code editor live sync
            const codeEditor = document.getElementById('ilaCodeEditor');
            if (codeEditor) {
                codeEditor.addEventListener('input', () => {
                    this.setDirty(true);
                    const iframe = document.getElementById('ilaPreviewIframe');
                    if (iframe && iframe.contentWindow) {
                        iframe.contentWindow.postMessage({
                            type: 'ILA_SET_FULL_HTML',
                            payload: { html: codeEditor.value }
                        }, '*');
                    }
                });
            }

            // Fullscreen Toggle
            const fsBtn = document.getElementById('ilaFullscreenBtn');
            if (fsBtn) {
                fsBtn.addEventListener('click', () => {
                    const builder = document.getElementById('ilaBuilderView');
                    if (builder) builder.classList.toggle('fullscreen-mode');
                });
            }

            // postMessage from iframe
            window.addEventListener('message', (event) => {
                if (!event.data || !event.data.type) return;

                switch (event.data.type) {
                    case 'ILA_ELEMENT_SELECTED':
                        this.handleElementSelected(event.data.payload);
                        break;

                    case 'ILA_CANVAS_HTML_UPDATED':
                        if (event.data.payload && event.data.payload.html) {
                            if (codeEditor) {
                                codeEditor.value = event.data.payload.html;
                            }
                            this.setDirty(true);
                        }
                        break;
                }
            });
        },

        setupShortcuts: function() {
            window.addEventListener('keydown', (e) => {
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    if (this.activeView === 'builder') {
                        this.savePage();
                    }
                }
            });
        },

        escapeHtml: function(str) {
            return String(str || '').replace(/[&<>"']/g, m => ({
                '&': '&amp;',
                '<': '&lt;',
                '>': '&gt;',
                '"': '&quot;',
                "'": '&#039;'
            })[m]);
        },

        rgbToHex: function(rgb) {
            if (!rgb || rgb.startsWith('#')) return rgb || '#000000';
            const res = rgb.match(/\d+/g);
            if (!res || res.length < 3) return '#000000';
            return '#' + res.slice(0, 3).map(x => parseInt(x).toString(16).padStart(2, '0')).join('');
        }
    };

    window.ILA = ILA;
})(window, document);
