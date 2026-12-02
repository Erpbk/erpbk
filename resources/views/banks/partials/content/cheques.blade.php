{{-- Soft-nav fragment hook: future partials return this view alone. --}}
<div data-soft-nav-fragment="banks-cheques">
  @include('flash::message')
  @can('cash_&_banks_cheques_view')
  <div class="card rider-mcard mb-1" id="bank-cheques-card">
    <div class="rider-mhdr">
      <div class="rider-hic" aria-hidden="true"><i class="ti ti-file-check"></i></div>
      <div class="rider-htt">
        <b>Cheques</b>
        <span>Cheques linked to this bank account</span>
      </div>
    </div>
    <div class="rider-mbar">
      <div class="rider-inv-search-wrap">
        <input type="search" id="quickSearch" name="quick_search" class="rider-field" placeholder="Quick Search..." value="{{ request('quick_search') }}" autocomplete="off">
      </div>
      <div class="rider-acts">
        @can('cash_&_banks_cheques_create')
          <a class="rider-btn show-modal" href="javascript:void(0);" data-size="lg" data-title="Add New Cheque" data-action="{{ route('cheques.create') }}?id={{ $banks->id }}">
            <i class="ti ti-plus"></i>Add New
          </a>
        @endcan
      </div>
    </div>
    <div class="card-body rider-mbody pt-0 px-0">
      <div class="module-list cheques-list">
        <div class="rider-tw table-responsive rl-tbox" id="table-data">
          @include('cheques.table', ['listTable' => true])
        </div>
      </div>
    </div>
  </div>
  @else
  <div class="text-center mt-5">
    <h3>You do not have permission to view Cheques.</h3>
  </div>
  @endcan
</div>

@include('delete_requests._confirm_delete_script', [
  'entityName' => 'Cheque',
  'confirmText' => 'This will submit a delete request or move the cheque to the Recycle Bin.',
])
<script>
(function () {
  if (!window.jQuery) return;
  var $ = window.jQuery;
  var root = document.querySelector('[data-soft-nav-fragment="banks-cheques"]');
  if (!root) return;

  $(document).off('click.bankProfTab', '.delete-cheque').on('click.bankProfTab', '.delete-cheque', function (e) {
    e.preventDefault();
    if (typeof confirmDelete === 'function') confirmDelete($(this).data('url'));
  });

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
})();
</script>
