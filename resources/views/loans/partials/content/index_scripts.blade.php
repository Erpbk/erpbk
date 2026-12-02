{{-- Page init lives here (not only in @section('page-script')) so loans-content-nav can re-run after swap. --}}
@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Loan',
  'confirmText' => 'This will move the loan (and its installments) to the Recycle Bin, or submit a delete request if approval is required.',
])
<script>
(function () {
  if (!window.jQuery) return;
  var $ = window.jQuery;

  window.confirmDisburse = function (url) {
    Swal.fire({
      title: 'Disburse this loan?',
      text: 'This will create the COA account and post GL entries.',
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Yes, disburse'
    }).then(function (result) {
      if (!result.isConfirmed) return;
      $('#loading-overlay').show();
      $.ajax({
        url: url,
        type: 'POST',
        data: { _token: '{{ csrf_token() }}' },
        success: function (response) {
          $('#loading-overlay').hide();
          Swal.fire({ icon: 'success', title: 'Disbursed', text: response.message || 'Loan disbursed successfully.' }).then(function () { location.reload(); });
        },
        error: function (xhr) {
          $('#loading-overlay').hide();
          Swal.fire({ icon: 'error', title: 'Error', text: xhr.responseJSON?.message || 'Disbursement failed.' });
        }
      });
    });
  };

  function bindLoansIndex() {
    $('#status, #branch_id').each(function () {
      if ($(this).hasClass('select2-hidden-accessible')) return;
      $(this).select2({ dropdownParent: $('#searchTopbody'), allowClear: true, placeholder: 'Select' });
    });

    function refreshLoansTable(extra) {
      // List-filter AJAX (JSON tableData) — not soft-nav / not future partials.
      $('#loading-overlay').show();
      var params = $('#filterForm').serializeArray()
        .filter(function (f) { return f.name !== '_token' && String(f.value || '').trim() !== ''; });
      if (extra) {
        Object.keys(extra).forEach(function (k) {
          params.push({ name: k, value: extra[k] });
        });
      }
      var qs = $.param(params);
      $.ajax({
        url: "{{ route('loans.index') }}",
        type: 'GET',
        data: qs,
        headers: { 'X-Requested-With': 'XMLHttpRequest' },
        success: function (data) {
          if (data.tableData) $('#tbox').html(data.tableData);
          if (data.pagination !== undefined) $('#rlPagerWrap').html(data.pagination);
          history.pushState(null, '', "{{ route('loans.index') }}" + (qs ? '?' + qs : ''));
          $('#loading-overlay').hide();
        },
        error: function () {
          $('#loading-overlay').hide();
        }
      });
    }

    $('#filterForm').off('submit.loansSoftNav').on('submit.loansSoftNav', function (e) {
      e.preventDefault();
      refreshLoansTable({ page: 1 });
    });

    $('#rlPagerWrap').off('click.loansSoftNav', 'a.rl-pg[data-page]').on('click.loansSoftNav', 'a.rl-pg[data-page]', function (e) {
      e.preventDefault();
      refreshLoansTable({ page: this.dataset.page });
      var tbox = document.getElementById('tbox');
      if (tbox) tbox.scrollTop = 0;
    });
    $('#rlPagerWrap').off('change.loansSoftNav', '#rlPerPage').on('change.loansSoftNav', '#rlPerPage', function () {
      refreshLoansTable({ per_page: this.value, page: 1 });
    });

    $('#filterBtn, .openFilterSidebar').off('click.loansSoftNav').on('click.loansSoftNav', function () {
      $('#filterSidebar').addClass('open');
      $('#filterOverlay').addClass('show');
    });
    $('#closeSidebar, #filterOverlay').off('click.loansSoftNav').on('click.loansSoftNav', function () {
      $('#filterSidebar').removeClass('open');
      $('#filterOverlay').removeClass('show');
    });

    $('#q').off('input.loansSoftNav').on('input.loansSoftNav', function () {
      var q = this.value.toLowerCase();
      $('#tbox tbody tr').each(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
      });
    });

    $('#copyBtn').off('click.loansSoftNav').on('click.loansSoftNav', function () {
      var rows = [];
      $('#tbox table tr').each(function () {
        var cols = [];
        $(this).find('th,td').each(function () { cols.push($(this).text().trim()); });
        rows.push(cols.join('\t'));
      });
      navigator.clipboard.writeText(rows.join('\n')).then(function () {
        Swal.fire({ toast: true, position: 'top-end', icon: 'success', title: 'Copied', showConfirmButton: false, timer: 1200 });
      });
    });
  }

  windowLoansIndex();
  window.loansIndexReinit = bindLoansIndex;
})();
</script>
