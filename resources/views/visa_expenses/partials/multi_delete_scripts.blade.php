@once
<div class="modal fade" id="visaBulkDeleteConfirmModal" tabindex="-1" aria-labelledby="visaBulkDeleteConfirmTitle" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered">
    <div class="modal-content border-0 shadow">
      <div class="modal-header nb-wave-modal nb-wave-modal--plus" id="visaBulkDeleteConfirmHeader">
        <h5 class="modal-title" id="visaBulkDeleteConfirmTitle">
          <span class="nb-wave-modal-title">Submit Deletion Request</span>
          <span class="nb-wave-modal-sub d-block">Selected tickets go to Deletion Requests for approval</span>
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
      </div>
      <div class="modal-body py-4">
        <div class="d-flex align-items-start gap-3">
          <div class="flex-shrink-0 rounded-circle d-inline-flex align-items-center justify-content-center"
               style="width:42px;height:42px;background:#fff7ed;color:#c2410c;">
            <i class="ti ti-alert-triangle" style="font-size:1.35rem;"></i>
          </div>
          <div>
            <div class="fw-semibold mb-1" id="visaBulkDeleteConfirmHeading">Are you sure?</div>
            <div class="text-muted" id="visaBulkDeleteConfirmText">This will submit a deletion request for the selected tickets.</div>
          </div>
        </div>
      </div>
      <div class="modal-footer border-0 pt-0">
        <button type="button" class="btn btn-label-secondary" data-bs-dismiss="modal">Cancel</button>
        <button type="button" class="btn btn-primary" id="visaBulkDeleteConfirmBtn">
          <i class="ti ti-send me-1"></i> Submit Request
        </button>
      </div>
    </div>
  </div>
</div>
@endonce
<script>
(function () {
  function closestCard(el) {
    return el ? el.closest('.rider-visa-card, .rider-mcard') : null;
  }

  function closestDemo(el) {
    if (!el) return null;
    var card = closestCard(el);
    if (card) {
      return card.querySelector('.module-list') || card;
    }
    return el.closest('.module-list');
  }

  function findDeleteBtn(scope, selector) {
    if (!scope) return null;
    var card = closestCard(scope) || (scope.closest ? closestCard(scope) : null);
    if (!card && scope.querySelector) {
      card = scope.closest ? closestCard(scope) : null;
    }
    if (card) {
      var inActs = card.querySelector('.rider-visa-acts ' + selector);
      if (inActs) return inActs;
    }
    return scope.querySelector ? scope.querySelector(selector) : null;
  }

  function deleteLabelHtml(count, preferRider) {
    if (preferRider) {
      return '<i class="ti ti-trash"></i>Delete Selected (' + count + ')';
    }
    return '<i class="fa fa-trash me-1"></i> Delete Selected (' + count + ')';
  }

  function ensureWaveHeader() {
    var header = document.getElementById('visaBulkDeleteConfirmHeader');
    if (!header) return;
    if (window.NbWaveBanner && typeof window.NbWaveBanner.applyModal === 'function') {
      window.NbWaveBanner.applyModal(header, { plus: true });
    } else {
      header.classList.add('nb-wave-modal', 'nb-wave-modal--plus');
    }
  }

  function openBulkDeleteConfirm(opts) {
    opts = opts || {};
    var modalEl = document.getElementById('visaBulkDeleteConfirmModal');
    if (!modalEl) {
      if (window.confirm(opts.text || 'Submit deletion request?')) {
        if (typeof opts.onConfirm === 'function') opts.onConfirm();
      }
      return;
    }

    var titleEl = document.getElementById('visaBulkDeleteConfirmTitle');
    var headingEl = document.getElementById('visaBulkDeleteConfirmHeading');
    var textEl = document.getElementById('visaBulkDeleteConfirmText');
    var confirmBtn = document.getElementById('visaBulkDeleteConfirmBtn');

    if (titleEl) {
      titleEl.innerHTML =
        '<span class="nb-wave-modal-title">' + (opts.title || 'Submit Deletion Request') + '</span>' +
        '<span class="nb-wave-modal-sub d-block">' + (opts.subtitle || 'Selected tickets go to Deletion Requests for approval') + '</span>';
    }
    if (headingEl) headingEl.textContent = opts.heading || 'Are you sure?';
    if (textEl) textEl.textContent = opts.text || '';
    if (confirmBtn) {
      confirmBtn.innerHTML = '<i class="ti ti-send me-1"></i> ' + (opts.confirmLabel || 'Submit Request');
      confirmBtn.disabled = false;
    }

    ensureWaveHeader();

    var onConfirm = typeof opts.onConfirm === 'function' ? opts.onConfirm : null;
    var handler = function () {
      if (confirmBtn) confirmBtn.removeEventListener('click', handler);
      if (window.bootstrap && window.bootstrap.Modal) {
        window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
      } else if (window.jQuery && $(modalEl).modal) {
        $(modalEl).modal('hide');
      }
      if (onConfirm) onConfirm();
    };

    if (confirmBtn) {
      confirmBtn.onclick = null;
      confirmBtn.addEventListener('click', handler);
    }

    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).show();
    } else if (window.jQuery && $(modalEl).modal) {
      $(modalEl).modal('show');
    }
  }

  function showBulkDeleteResult(response) {
    var queued = !!(response && (response.queued || response.queued_count > 0));
    var message = (response && response.message) || 'Done';
    if (typeof toastr !== 'undefined') {
      if (queued) toastr.warning(message);
      else toastr.success(message);
    } else if (typeof Swal !== 'undefined') {
      Swal.fire({
        toast: true,
        position: 'top-end',
        icon: queued ? 'warning' : 'success',
        title: queued ? 'Deletion request submitted' : 'Done',
        text: message,
        showConfirmButton: false,
        timer: 2400,
        timerProgressBar: true
      });
    }
    if (!response || response.reload !== false) {
      setTimeout(function () { location.reload(); }, 450);
    }
  }

  function showBulkDeleteError(xhr) {
    var message = (xhr && xhr.responseJSON && xhr.responseJSON.message)
      || 'Could not submit deletion request.';
    if (typeof toastr !== 'undefined') {
      toastr.error(message);
    } else if (typeof Swal !== 'undefined') {
      Swal.fire({ icon: 'error', title: 'Error', text: message });
    } else {
      alert(message);
    }
  }

  function postBulkDelete(url, selectedIds) {
    if (typeof Swal !== 'undefined') {
      Swal.fire({
        title: 'Submitting...',
        allowOutsideClick: false,
        didOpen: function () { Swal.showLoading(); }
      });
    }
    $.ajax({
      url: url,
      type: 'POST',
      dataType: 'json',
      headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
      data: { _token: @json(csrf_token()), ids: selectedIds },
      success: function (response) {
        if (typeof Swal !== 'undefined') Swal.close();
        showBulkDeleteResult(response);
      },
      error: function (xhr) {
        if (typeof Swal !== 'undefined') Swal.close();
        showBulkDeleteError(xhr);
      }
    });
  }

  window.toggleVisaExpenseSelectAll = function (selectAllCheckbox) {
    var demo = closestDemo(selectAllCheckbox);
    if (!demo) return;
    demo.querySelectorAll('.visa-expense-checkbox').forEach(function (checkbox) {
      checkbox.checked = !!selectAllCheckbox.checked;
    });
    window.updateVisaExpenseDeleteButton(selectAllCheckbox);
  };

  window.updateVisaExpenseDeleteButton = function (fromEl) {
    var demo = closestDemo(fromEl || document.getElementById('visaExpenseSelectAll'));
    if (!demo) return;
    var selected = demo.querySelectorAll('.visa-expense-checkbox:checked');
    var card = closestCard(fromEl) || closestCard(demo);
    var deleteBtn = findDeleteBtn(demo, '.js-visa-expense-delete-selected')
      || (card && card.querySelector('.js-visa-expense-delete-selected'))
      || demo.querySelector('.js-visa-expense-delete-selected');
    var selectAll = demo.querySelector('#visaExpenseSelectAll, .js-visa-expense-select-all');
    var preferRider = !!(deleteBtn && deleteBtn.classList.contains('rider-btn'));
    if (deleteBtn) {
      if (selected.length > 0) {
        deleteBtn.style.display = 'inline-flex';
        deleteBtn.innerHTML = deleteLabelHtml(selected.length, preferRider);
      } else {
        deleteBtn.style.display = 'none';
      }
    }
    if (!selectAll) return;
    var all = demo.querySelectorAll('.visa-expense-checkbox');
    if (selected.length === 0) {
      selectAll.indeterminate = false;
      selectAll.checked = false;
    } else if (selected.length === all.length) {
      selectAll.indeterminate = false;
      selectAll.checked = true;
    } else {
      selectAll.indeterminate = true;
    }
  };

  window.deleteSelectedVisaExpenses = function (fromEl) {
    var demo = closestDemo(fromEl || document.getElementById('visaExpenseDeleteSelectedBtn'));
    var selectedIds = Array.from((demo || document).querySelectorAll('.visa-expense-checkbox:checked')).map(function (cb) {
      return cb.value;
    });
    if (selectedIds.length === 0) {
      if (typeof toastr !== 'undefined') toastr.error('Please select expenses to delete');
      else if (typeof Swal !== 'undefined') Swal.fire('Error', 'Please select expenses to delete', 'error');
      return;
    }

    openBulkDeleteConfirm({
      title: 'Submit Deletion Request',
      subtitle: 'Selected tickets go to Deletion Requests for approval',
      heading: 'Delete ' + selectedIds.length + ' visa expense' + (selectedIds.length === 1 ? '' : 's') + '?',
      text: 'This will submit a deletion request for ' + selectedIds.length + ' selected ticket'
        + (selectedIds.length === 1 ? '' : 's')
        + '. Each request will appear separately under Deletion Requests.',
      confirmLabel: 'Submit Request',
      onConfirm: function () {
        postBulkDelete(@json(route('VisaExpense.bulkDelete')), selectedIds);
      }
    });
  };

  window.toggleInstallmentSelectAll = function (selectAllCheckbox) {
    var demo = closestDemo(selectAllCheckbox);
    if (!demo) return;
    demo.querySelectorAll('.installment-checkbox').forEach(function (checkbox) {
      checkbox.checked = !!selectAllCheckbox.checked;
    });
    window.updateInstallmentDeleteButton(selectAllCheckbox);
  };

  window.updateInstallmentDeleteButton = function (fromEl) {
    var demo = closestDemo(fromEl || document.querySelector('.installment-checkbox'));
    if (!demo) return;
    var selected = demo.querySelectorAll('.installment-checkbox:checked');
    var card = closestCard(fromEl) || closestCard(demo);
    var deleteBtn = findDeleteBtn(demo, '.js-installment-delete-selected')
      || (card && card.querySelector('.js-installment-delete-selected'))
      || demo.querySelector('.js-installment-delete-selected');
    var selectAll = demo.querySelector('.js-installment-select-all');
    var preferRider = !!(deleteBtn && deleteBtn.classList.contains('rider-btn'));
    if (deleteBtn) {
      if (selected.length > 0) {
        deleteBtn.style.display = 'inline-flex';
        deleteBtn.innerHTML = deleteLabelHtml(selected.length, preferRider);
      } else {
        deleteBtn.style.display = 'none';
      }
    }
    if (!selectAll) return;
    var all = demo.querySelectorAll('.installment-checkbox');
    if (selected.length === 0) {
      selectAll.indeterminate = false;
      selectAll.checked = false;
    } else if (selected.length === all.length) {
      selectAll.indeterminate = false;
      selectAll.checked = true;
    } else {
      selectAll.indeterminate = true;
    }
  };

  window.deleteSelectedInstallments = function (fromEl) {
    var demo = closestDemo(fromEl || document.querySelector('.js-installment-delete-selected'));
    var selectedIds = Array.from((demo || document).querySelectorAll('.installment-checkbox:checked')).map(function (cb) {
      return cb.value;
    });
    if (selectedIds.length === 0) {
      if (typeof toastr !== 'undefined') toastr.error('Please select installments to delete');
      else if (typeof Swal !== 'undefined') Swal.fire('Error', 'Please select installments to delete', 'error');
      return;
    }

    var listRoot = (demo && demo.getAttribute && demo.getAttribute('data-bulk-delete-url'))
      ? demo
      : (demo && demo.querySelector ? demo.querySelector('[data-bulk-delete-url]') : null);
    var url = (listRoot && listRoot.getAttribute('data-bulk-delete-url'))
      || (demo && demo.getAttribute && demo.getAttribute('data-bulk-delete-url'))
      || @json(route('Installments.bulkDeleteInstallments'));
    if (!url) {
      if (typeof toastr !== 'undefined') toastr.error('Bulk delete URL is not configured.');
      else if (typeof Swal !== 'undefined') Swal.fire('Error', 'Bulk delete URL is not configured.', 'error');
      return;
    }

    openBulkDeleteConfirm({
      title: 'Submit Deletion Request',
      subtitle: 'Selected installments go to Deletion Requests for approval',
      heading: 'Delete ' + selectedIds.length + ' installment' + (selectedIds.length === 1 ? '' : 's') + '?',
      text: 'This will submit a deletion request for ' + selectedIds.length + ' selected installment'
        + (selectedIds.length === 1 ? '' : 's')
        + '. Each request will appear separately under Deletion Requests.',
      confirmLabel: 'Submit Request',
      onConfirm: function () {
        postBulkDelete(url, selectedIds);
      }
    });
  };
})();
</script>
