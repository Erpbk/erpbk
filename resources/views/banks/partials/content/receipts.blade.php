{{-- Soft-nav fragment hook: future partials return this view alone. --}}
<div data-soft-nav-fragment="banks-receipts">
  @include('flash::message')
  @can('cash_&_banks_receipts_view')
  <div class="card rider-mcard mb-1" id="bank-receipts-card">
    <div class="rider-mhdr">
      <div class="rider-hic" aria-hidden="true"><i class="ti ti-receipt"></i></div>
      <div class="rider-htt">
        <b>Receipts</b>
        <span>Incoming receipts into this bank account</span>
      </div>
    </div>
    <div class="rider-mbar">
      <div class="rider-inv-search-wrap">
        <input type="search" id="quickSearch" name="quick_search" class="rider-field" placeholder="Quick Search..." value="{{ request('quick_search') }}" autocomplete="off">
      </div>
      <div class="rider-acts">
        @can('cash_&_banks_receipts_create')
          <a class="rider-btn show-modal" href="javascript:void(0);" data-size="xl" data-title="Add New Receipt" data-action="{{ route('receipts.create') }}?id={{ $banks->id }}">
            <i class="ti ti-plus"></i>Add New
          </a>
        @endcan
      </div>
    </div>
    <div class="card-body rider-mbody pt-0 px-0">
      <div class="module-list">
        <div class="rider-tw table-responsive rl-tbox" id="table-data">
          @include('receipts.table')
        </div>
      </div>
    </div>
  </div>
  @else
  <div class="text-center mt-5">
    <h3>You do not have permission to view Receipts.</h3>
  </div>
  @endcan
</div>

<script>
(function () {
  if (!window.jQuery) return;
  var $ = window.jQuery;
  var root = document.querySelector('[data-soft-nav-fragment="banks-receipts"]');
  if (!root) return;

  $(root).find('#quickSearch').off('keyup.bankProfTab').on('keyup.bankProfTab', function (e) {
    if (e.keyCode !== 13 && $(this).val().length !== 0) return;
    var q = $(this).val();
    // List-filter AJAX (JSON tableData) — not soft-nav / not future partials.
    $.ajax({
      url: window.location.pathname,
      type: 'GET',
      data: { quick_search: q },
      headers: { 'X-Requested-With': 'XMLHttpRequest' },
      success: function (data) {
        if (data && data.tableData) {
          $('#table-data').html(data.tableData);
          var url = window.location.pathname + (q ? ('?quick_search=' + encodeURIComponent(q)) : '');
          history.pushState(null, '', url);
        }
      }
    });
  });

  $(document).off('click.bankProfTab', '.delete-receipt').on('click.bankProfTab', '.delete-receipt', function (e) {
    e.preventDefault();
    var url = $(this).data('url');
    if (typeof Swal === 'undefined') {
      if (confirm('Delete this receipt?')) {
        $.ajax({ url: url, type: 'DELETE', data: { _token: '{{ csrf_token() }}' }, success: function () { location.reload(); } });
      }
      return;
    }
    Swal.fire({
      title: 'Are you sure?',
      text: "You won't be able to revert this!",
      icon: 'warning',
      showCancelButton: true,
      confirmButtonColor: '#3085d6',
      cancelButtonColor: '#d33',
      confirmButtonText: 'Yes, delete it!'
    }).then(function (result) {
      if (!result.isConfirmed) return;
      $.ajax({
        url: url,
        type: 'DELETE',
        data: { _token: '{{ csrf_token() }}' },
        success: function () {
          Swal.fire('Deleted!', 'Receipt has been deleted.', 'success').then(function () { location.reload(); });
        },
        error: function (xhr) {
          Swal.fire('Error!', 'Failed to delete Receipt. ' + (xhr.responseJSON?.message || xhr.statusText || 'Unknown error'), 'error');
        }
      });
    });
  });
})();
</script>
