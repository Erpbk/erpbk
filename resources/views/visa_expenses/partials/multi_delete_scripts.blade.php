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
      // scope may already be the module-list inside a card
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
      Swal.fire('Error', 'Please select expenses to delete', 'error');
      return;
    }

    Swal.fire({
      title: 'Are you sure?',
      text: 'You are about to delete ' + selectedIds.length + ' visa expense(s).',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete them!'
    }).then(function (result) {
      if (!result.isConfirmed) return;
      Swal.fire({ title: 'Deleting...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
      $.ajax({
        url: @json(route('VisaExpense.bulkDelete')),
        type: 'POST',
        dataType: 'json',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        data: { _token: @json(csrf_token()), ids: selectedIds },
        success: function (response) {
          Swal.fire({ title: response.success ? 'Done' : 'Notice', text: response.message || 'Done', icon: response.success ? 'success' : 'warning' })
            .then(function () { if (response.reload !== false) location.reload(); });
        },
        error: function (xhr) {
          Swal.fire({
            title: 'Error!',
            text: (xhr.responseJSON && xhr.responseJSON.message) || 'Could not delete selected expenses.',
            icon: 'error'
          });
        }
      });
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
      Swal.fire('Error', 'Please select installments to delete', 'error');
      return;
    }

    var listRoot = (demo && demo.getAttribute && demo.getAttribute('data-bulk-delete-url'))
      ? demo
      : (demo && demo.querySelector ? demo.querySelector('[data-bulk-delete-url]') : null);
    var url = (listRoot && listRoot.getAttribute('data-bulk-delete-url'))
      || (demo && demo.getAttribute && demo.getAttribute('data-bulk-delete-url'))
      || @json(route('Installments.bulkDeleteInstallments'));
    if (!url) {
      Swal.fire('Error', 'Bulk delete URL is not configured.', 'error');
      return;
    }

    Swal.fire({
      title: 'Are you sure?',
      text: 'You are about to delete ' + selectedIds.length + ' installment(s).',
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#d33',
      cancelButtonColor: '#3085d6',
      confirmButtonText: 'Yes, delete them!'
    }).then(function (result) {
      if (!result.isConfirmed) return;
      Swal.fire({ title: 'Deleting...', allowOutsideClick: false, didOpen: function () { Swal.showLoading(); } });
      $.ajax({
        url: url,
        type: 'POST',
        dataType: 'json',
        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        data: { _token: @json(csrf_token()), ids: selectedIds },
        success: function (response) {
          Swal.fire({ title: response.success ? 'Done' : 'Notice', text: response.message || 'Done', icon: response.success ? 'success' : 'warning' })
            .then(function () { if (response.reload !== false) location.reload(); });
        },
        error: function (xhr) {
          Swal.fire({
            title: 'Error!',
            text: (xhr.responseJSON && xhr.responseJSON.message) || 'Could not delete selected installments.',
            icon: 'error'
          });
        }
      });
    });
  };
})();
</script>
