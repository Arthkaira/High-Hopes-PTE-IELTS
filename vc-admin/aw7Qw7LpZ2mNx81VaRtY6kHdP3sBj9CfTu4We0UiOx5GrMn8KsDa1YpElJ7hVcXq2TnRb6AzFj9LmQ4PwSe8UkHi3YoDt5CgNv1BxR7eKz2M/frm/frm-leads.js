(function (window, document) {
  'use strict';

  if (typeof window.DataTable === 'undefined' || !window.vcFrmLeadConfig) {
    return;
  }

  const config = window.vcFrmLeadConfig;
  const tableElement = document.getElementById(config.tableId);
  const refreshButton = document.getElementById(config.refreshButtonId);
  const deleteAllButton = document.getElementById(config.deleteAllButtonId);
  const toast = document.getElementById(config.toastId);
  const modal = document.getElementById(config.modalId);
  const modalTitle = document.getElementById(config.modalTitleId);
  const modalSub = document.getElementById(config.modalSubId);
  const modalBody = document.getElementById(config.modalBodyId);
  const modalClose = document.getElementById(config.modalCloseId);

  if (!tableElement) {
    return;
  }

  let table = null;
  let toastTimer = null;

  function escapeHtml(value) {
    return String(value == null ? '' : value)
      .replace(/&/g, '&amp;')
      .replace(/</g, '&lt;')
      .replace(/>/g, '&gt;')
      .replace(/"/g, '&quot;')
      .replace(/'/g, '&#39;');
  }

  function request(url, options) {
    const settings = options || {};

    return fetch(url, {
      method: settings.method || 'GET',
      headers: settings.body ? {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      } : {
        'X-Requested-With': 'XMLHttpRequest'
      },
      body: settings.body ? JSON.stringify(settings.body) : undefined,
      credentials: 'same-origin'
    }).then(function (response) {
      return response.json().catch(function () {
        return { ok: false, message: 'Invalid server response.' };
      }).then(function (payload) {
        if (!response.ok || !payload.ok) {
          throw new Error(payload && payload.message ? payload.message : 'Request failed.');
        }

        return payload;
      });
    });
  }

  function showToast(message, tone) {
    if (!toast) {
      return;
    }

    toast.textContent = message || '';
    toast.className = 'vcFrmLeadToast is-visible';
    if (tone) {
      toast.classList.add('is-' + tone);
    }

    window.clearTimeout(toastTimer);
    toastTimer = window.setTimeout(function () {
      toast.className = 'vcFrmLeadToast';
    }, 3200);
  }

  function confirmDialog(title, text, confirmText, tone) {
    if (window.Swal && typeof window.Swal.fire === 'function') {
      return window.Swal.fire({
        title: title,
        text: text,
        icon: tone || 'warning',
        showCancelButton: true,
        confirmButtonText: confirmText,
        cancelButtonText: 'Cancel',
        reverseButtons: true,
        confirmButtonColor: tone === 'error' ? '#dc2626' : '#083f88',
        cancelButtonColor: '#64748b',
        focusCancel: true
      }).then(function (result) {
        return !!(result && result.isConfirmed);
      });
    }

    return Promise.resolve(window.confirm(text));
  }

  function renderCell(column, value, row, type) {
    const fieldValue = value == null || value === '' ? '-' : value;

    if (column.sortField && (type === 'sort' || type === 'type')) {
      return row[column.sortField] || 0;
    }

    if (column.kind === 'email' && fieldValue !== '-') {
      return '<a class="vcFrmLeadLink" href="mailto:' + escapeHtml(fieldValue) + '">' + escapeHtml(fieldValue) + '</a>';
    }

    if (column.kind === 'url' && fieldValue !== '-') {
      return '<a class="vcFrmLeadLink" href="' + escapeHtml(fieldValue) + '" target="_blank" rel="noopener noreferrer">' + escapeHtml(fieldValue) + '</a>';
    }

    if (column.kind === 'message') {
      return '<span class="vcFrmLeadMessage">' + escapeHtml(fieldValue) + '</span>';
    }

    if (column.kind === 'date') {
      return '<span class="vcFrmLeadDate">' + escapeHtml(fieldValue) + '</span>';
    }

    return '<span>' + escapeHtml(fieldValue) + '</span>';
  }

  function renderActionCell(row, type) {
    if (type === 'sort' || type === 'type') {
      return '';
    }

    return '' +
      '<div class="vcFrmLeadActions">' +
        '<button type="button" class="vcFrmLeadAction js-vcFrmLeadView" data-id="' + escapeHtml(row.id) + '" title="View">' +
          '<i class="mdi mdi-eye-outline"></i>' +
        '</button>' +
        '<button type="button" class="vcFrmLeadAction is-delete js-vcFrmLeadDelete" data-id="' + escapeHtml(row.id) + '" title="Delete">' +
          '<i class="mdi mdi-trash-can-outline"></i>' +
        '</button>' +
      '</div>';
  }

  function renderSection(section) {
    const items = Array.isArray(section.items) ? section.items : [];

    return '' +
      '<section class="vcFrmLeadSection">' +
        '<h4 class="vcFrmLeadSectionTitle">' + escapeHtml(section.title || '') + '</h4>' +
        '<div class="vcFrmLeadSectionGrid">' +
          items.map(function (item) {
            return '' +
              '<article class="vcFrmLeadField' + (item.full ? ' is-full' : '') + '">' +
                '<span class="vcFrmLeadFieldLabel">' + escapeHtml(item.label || '') + '</span>' +
                '<div class="vcFrmLeadFieldValue">' + escapeHtml(item.value || '-') + '</div>' +
              '</article>';
          }).join('') +
        '</div>' +
      '</section>';
  }

  function openModal() {
    if (modal) {
      modal.hidden = false;
    }
  }

  function closeModal() {
    if (modal) {
      modal.hidden = true;
    }
  }

  function setToolbarState(isBusy, hasRows) {
    if (refreshButton) {
      refreshButton.disabled = isBusy;
    }

    if (deleteAllButton) {
      deleteAllButton.disabled = isBusy || !hasRows;
    }
  }

  function buildColumns() {
    const columns = config.columns.map(function (column) {
      return {
        data: column.data,
        title: column.title,
        orderable: column.orderable !== false,
        searchable: column.searchable !== false,
        className: column.className || '',
        render: function (value, type, row) {
          return renderCell(column, value, row, type);
        }
      };
    });

    columns.push({
      data: null,
      title: 'Action',
      orderable: false,
      searchable: false,
      className: 'vcFrmLeadActionCol',
      render: function (value, type, row) {
        return renderActionCell(row, type);
      }
    });

    return columns;
  }

  function createTable() {
    return new window.DataTable(tableElement, {
      data: [],
      columns: buildColumns(),
      autoWidth: false,
      pageLength: 10,
      lengthMenu: [5, 10, 15, 25, 50, 100, -1],
      order: [[0, 'desc']],
      scrollX: true,
      searching: true,
      pagingType: 'simple_numbers',
      language: {
        search: '',
        searchPlaceholder: 'Search',
        lengthMenu: 'Show _MENU_ entries',
        zeroRecords: 'No enquiries found.',
        emptyTable: 'No enquiries found.',
        info: 'Showing _START_ to _END_ of _TOTAL_ entries',
        infoEmpty: 'Showing 0 to 0 of 0 entries',
        paginate: {
          previous: 'Previous',
          next: 'Next'
        }
      },
      layout: {
        topStart: 'pageLength',
        topEnd: 'search',
        bottomStart: 'info',
        bottomEnd: 'paging'
      }
    });
  }

  function loadRows(resetPaging) {
    setToolbarState(true, false);

    return request(config.fetchUrl).then(function (payload) {
      const rows = Array.isArray(payload.rows) ? payload.rows : [];
      table.clear();
      table.rows.add(rows);
      table.draw(resetPaging !== false);
      setToolbarState(false, rows.length > 0);
    }).catch(function (error) {
      table.clear().draw();
      setToolbarState(false, false);
      showToast(error.message || 'Unable to load lead data right now.', 'error');
    });
  }

  function loadView(id) {
    if (!modalTitle || !modalSub || !modalBody) {
      return;
    }

    openModal();
    modalTitle.textContent = config.pageTitle;
    modalSub.textContent = 'Loading lead details...';
    modalBody.innerHTML = '<section class="vcFrmLeadSection"><div class="vcFrmLeadFieldValue">Please wait while the lead details are being loaded.</div></section>';

    request(config.viewUrl + '?id=' + encodeURIComponent(String(id))).then(function (payload) {
      const row = payload.row || {};
      const sections = Array.isArray(row.sections) ? row.sections : [];

      modalTitle.textContent = row.title || config.pageTitle;
      modalSub.textContent = row.subtitle || '';
      modalBody.innerHTML = sections.length
        ? sections.map(renderSection).join('')
        : '<section class="vcFrmLeadSection"><div class="vcFrmLeadFieldValue">No additional detail was found for this lead.</div></section>';
    }).catch(function (error) {
      modalBody.innerHTML = '<section class="vcFrmLeadSection"><div class="vcFrmLeadFieldValue">' + escapeHtml(error.message || 'Unable to load lead details.') + '</div></section>';
    });
  }

  function deleteLead(id) {
    confirmDialog('Delete Lead?', 'This lead will be deleted permanently.', 'Yes, Delete', 'warning').then(function (confirmed) {
      if (!confirmed) {
        return;
      }

      setToolbarState(true, true);
      request(config.deleteUrl, {
        method: 'POST',
        body: { id: id }
      }).then(function (payload) {
        showToast(payload.message || 'Lead deleted successfully.', 'success');
        return loadRows(false);
      }).catch(function (error) {
        setToolbarState(false, true);
        showToast(error.message || 'Unable to delete this lead.', 'error');
      });
    });
  }

  function deleteAll() {
    confirmDialog('Delete All Leads?', 'All leads in this section will be deleted permanently.', 'Yes, Delete All', 'warning').then(function (confirmed) {
      if (!confirmed) {
        return;
      }

      setToolbarState(true, true);
      request(config.deleteUrl, {
        method: 'POST',
        body: { mode: 'all' }
      }).then(function (payload) {
        showToast(payload.message || 'All leads deleted successfully.', 'success');
        return loadRows(true);
      }).catch(function (error) {
        setToolbarState(false, true);
        showToast(error.message || 'Unable to delete all leads.', 'error');
      });
    });
  }

  table = createTable();

  if (refreshButton) {
    refreshButton.addEventListener('click', function () {
      loadRows(false);
    });
  }

  if (deleteAllButton) {
    deleteAllButton.addEventListener('click', deleteAll);
  }

  if (modalClose) {
    modalClose.addEventListener('click', closeModal);
  }

  if (modal) {
    modal.addEventListener('click', function (event) {
      if (event.target === modal) {
        closeModal();
      }
    });
  }

  tableElement.addEventListener('click', function (event) {
    const viewButton = event.target.closest('.js-vcFrmLeadView');
    if (viewButton) {
      const viewId = Number(viewButton.getAttribute('data-id') || 0);
      if (viewId > 0) {
        loadView(viewId);
      }
      return;
    }

    const deleteButton = event.target.closest('.js-vcFrmLeadDelete');
    if (deleteButton) {
      const deleteId = Number(deleteButton.getAttribute('data-id') || 0);
      if (deleteId > 0) {
        deleteLead(deleteId);
      }
    }
  });

  document.addEventListener('keydown', function (event) {
    if (event.key === 'Escape') {
      closeModal();
    }
  });

  loadRows(true);
})(window, document);
