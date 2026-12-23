@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Visa Expense',
    'confirmText' => 'This will submit a delete request or move the visa expense to the Recycle Bin.',
    'method' => 'GET',
])
@include('delete_requests._confirm_delete_script', [
    'entityName' => 'Voucher',
    'confirmText' => 'Submit a delete request for this voucher? It will stay in the list as Pending Deletion until an administrator approves.',
    'askReason' => true,
    'reasonField' => 'delete_reason',
    'functionName' => 'confirmVoucherDelete',
])
<script>
  (function () {
    var confirmVisaExpenseDelete = window.confirmDelete;
    window.confirmDelete = function (url) {
      if (url && /\/vouchers\/\d+/.test(String(url)) && typeof window.confirmVoucherDelete === 'function') {
        return window.confirmVoucherDelete(url);
      }
      return confirmVisaExpenseDelete(url);
    };
    window.confirmDelete.__erpbkDeleteConfirm = true;
  })();
</script>
<script type="text/javascript">
  function applyNbWaveModalHeader($modal) {
    var header = $modal.find('.modal-header').get(0);
    if (!header) return;
    if (window.NbWaveBanner && typeof window.NbWaveBanner.applyModal === 'function') {
      window.NbWaveBanner.applyModal(header, { plus: true });
    } else {
      header.classList.add('nb-wave-modal', 'nb-wave-modal--plus');
    }
  }

  $(document).on('click', '.show-modal[data-title^="New expense entry"]', function () {
    $('#modalTop').addClass('visa-expense-modal').removeClass('visa-installment-modal');
  });
  $(document).on('click', '.show-modal[data-title^="Create Installment Entry"]', function () {
    $('#modalTop').addClass('visa-installment-modal').removeClass('visa-expense-modal');
  });
  $('#modalTop').on('shown.bs.modal', function () {
    var $modal = $(this);
    if ($modal.find('.visa-expense-ticket-form').length) {
      $modal.addClass('visa-expense-modal').removeClass('visa-installment-modal');
      applyNbWaveModalHeader($modal);
    }
    if ($modal.find('.visa-installment-form').length) {
      $modal.addClass('visa-installment-modal').removeClass('visa-expense-modal');
      applyNbWaveModalHeader($modal);
    }
  });
  $('#modalTop').on('hidden.bs.modal', function () {
    $(this).removeClass('visa-expense-modal visa-installment-modal');
    $(this).find('.modal-header')
      .removeClass('nb-wave-banner nb-wave-banner--sm nb-wave-modal nb-wave-modal--plus');
    $(this).find('.modal-header .nb-wave-banner__layer').remove();
  });
  $(document).on('click', '#modalTop.visa-expense-modal .btn-close, #modalTop.visa-installment-modal .btn-close', function (e) {
    e.preventDefault();
    e.stopPropagation();
    var modalEl = document.getElementById('modalTop');
    if (!modalEl) return;
    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(modalEl).hide();
    } else if (window.jQuery && $('#modalTop').modal) {
      $('#modalTop').modal('hide');
    }
  });
</script>
<script type="text/javascript">
  $(document).ready(function() {
    $('#payment_status').select2({
      dropdownParent: $('#searchTopbody'),
      placeholder: "Filter By Payment Status",
      allowClear: true
    });
    $('#visa_status').select2({
      dropdownParent: $('#searchTopbody'),
      placeholder: "Filter By Visa Status",
      allowClear: true
    });
    $('#bike_id').select2({
      dropdownParent: $('#searchTopbody'),
      placeholder: "Filter By Bike Plate",
      allowClear: true
    });
  });
</script>

<script type="text/javascript">
  $(document).ready(function() {
    $('#filterForm').on('submit', function(e) {
      e.preventDefault();

      $('#loading-overlay').show();
      $('#searchModal').modal('hide');

      const loaderStartTime = Date.now();

      let filteredFields = $(this).serializeArray().filter(field => field.name !== '_token' && field.value.trim() !== '');
      let formData = $.param(filteredFields);

      $.ajax({
        url: "{{ route('VisaExpense.generatentries', ['id' => $account->id, 'renewal_category' => $activeRenewalCategory->id]) }}",
        type: "GET",
        data: formData,
        success: function(data) {
          $('#table-data').html(data.tableData);

          let newUrl = "{{ route('VisaExpense.generatentries', ['id' => $account->id, 'renewal_category' => $activeRenewalCategory->id]) }}" + (formData ? '?' + formData : '');
          history.pushState(null, '', newUrl);

          const elapsed = Date.now() - loaderStartTime;
          const remaining = 1000 - elapsed;
          setTimeout(() => $('#loading-overlay').hide(), remaining > 0 ? remaining : 0);
        },
        error: function(xhr, status, error) {
          console.error(error);

          const elapsed = Date.now() - loaderStartTime;
          const remaining = 1000 - elapsed;
          setTimeout(() => $('#loading-overlay').hide(), remaining > 0 ? remaining : 0);
        }
      });
    });
  });
</script>
<script>
  document.addEventListener('DOMContentLoaded', function() {
    const table = document.querySelector('#visaExpensesDataTable');
    if (!table) return;
    const headers = table.querySelectorAll('th.sorting');
    const tbody = table.querySelector('tbody');

    headers.forEach((header, colIndex) => {
      header.addEventListener('click', () => {
        const rows = Array.from(tbody.querySelectorAll('tr'));
        const isAsc = header.classList.contains('sorted-asc');

        headers.forEach(h => h.classList.remove('sorted-asc', 'sorted-desc'));

        header.classList.add(isAsc ? 'sorted-desc' : 'sorted-asc');

        rows.sort((a, b) => {
          let aText = a.children[colIndex]?.textContent.trim().toLowerCase();
          let bText = b.children[colIndex]?.textContent.trim().toLowerCase();

          const aVal = isNaN(aText) ? aText : parseFloat(aText);
          const bVal = isNaN(bText) ? bText : parseFloat(bText);

          if (aVal < bVal) return isAsc ? 1 : -1;
          if (aVal > bVal) return isAsc ? -1 : 1;
          return 0;
        });

        rows.forEach(row => tbody.appendChild(row));
      });
    });
  });
</script>

<script>
  document.addEventListener('click', function(e) {
    var btn = e.target.closest('.js-inline-update-btn');
    if (!btn) return;

    var row = btn.closest('tr[data-row-id]');
    if (!row) return;

    var updateUrl = btn.getAttribute('data-update-url');
    var id = btn.getAttribute('data-id');
    var amount = row.querySelector('.js-inline-amount')?.value || '';
    var date = row.querySelector('.js-inline-date')?.value || '';
    var billingMonth = row.querySelector('.js-inline-billing-month')?.value || '';

    var formData = new FormData();
    formData.append('_token', '{{ csrf_token() }}');
    formData.append('id', id);
    formData.append('amount', amount);
    formData.append('date', date);
    formData.append('billing_month', billingMonth);

    fetch(updateUrl, {
        method: 'POST',
        body: formData,
        headers: {
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      })
      .then(function(res) {
        return res.json();
      })
      .then(function(data) {
        if (data.success && typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'success',
            title: 'Saved',
            text: data.message || 'Updated successfully',
            timer: 1200,
            showConfirmButton: false
          });
          return;
        }
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: data.message || 'Could not update row.'
          });
        }
      })
      .catch(function() {
        if (typeof Swal !== 'undefined') {
          Swal.fire({
            icon: 'error',
            title: 'Error',
            text: 'Could not update row.'
          });
        }
      });
  });
</script>

<script>
  document.addEventListener('click', function(e) {
    var deleteLink = e.target.closest('.js-delete-visa-expense');
    if (!deleteLink) return;
    var url = deleteLink.getAttribute('data-delete-url');
    if (url) {
      confirmDelete(url);
    }
  });
</script>
<script>
  (function () {
    var search = document.getElementById('rider-visa-expense-search');
    if (!search) return;

    function filterRows() {
      var q = (search.value || '').toLowerCase().trim();
      var table = document.querySelector('#visaExpensesDataTable');
      if (!table) return;
      table.querySelectorAll('tbody tr').forEach(function (row) {
        if (row.querySelector('td[colspan]')) {
          row.style.display = '';
          return;
        }
        var text = (row.textContent || '').toLowerCase();
        row.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
      });
    }

    search.addEventListener('input', filterRows);
    document.addEventListener('visaExpensesTableUpdated', filterRows);
  })();
</script>
<script type="text/javascript">
  // Keep Actions menus usable inside sticky/overflow table cells (employee + rider profiles).
  function initVisaExpenseActionDropdowns() {
    if (!window.bootstrap || !bootstrap.Dropdown) return;
    document.querySelectorAll('#visaExpensesDataTable [data-bs-toggle="dropdown"]').forEach(function (el) {
      try {
        var existing = bootstrap.Dropdown.getInstance(el);
        if (existing) existing.dispose();
        new bootstrap.Dropdown(el, {
          popperConfig: function (defaultConfig) {
            return Object.assign({}, defaultConfig, {
              strategy: 'fixed',
              modifiers: (defaultConfig.modifiers || []).concat([{
                name: 'preventOverflow',
                options: { boundary: 'viewport' }
              }])
            });
          }
        });
      } catch (e) {}
    });
  }
  $(document).ready(initVisaExpenseActionDropdowns);
  document.addEventListener('visaExpensesTableUpdated', initVisaExpenseActionDropdowns);
</script>
@once
@include('visa_expenses.partials.multi_delete_scripts')
@endonce
