<table class="table table-striped dataTable no-footer" id="dataTableBuilder">
  @php $vf = static fn (string $f): bool => field_visible('expenses', $f); @endphp
  <thead class="text-center">
    <tr role="row">
      <th title="Voucher ID" class="sorting" tabindex="0" rowspan="1" colspan="1">Voucher ID</th>
      @if($vf('trans_date'))<th title="Date" class="sorting" tabindex="0" rowspan="1" colspan="1">Date</th>@endif
      @if($vf('trans_code'))<th title="Trans Code" class="sorting" tabindex="0" rowspan="1" colspan="1">Trans Code</th>@endif
      @if($vf('billing_month'))<th title="Billing Month" class="sorting" tabindex="0" rowspan="1" colspan="1">Billing Month</th>@endif
      @if($vf('reference_number'))<th title="Reference Number" class="sorting" tabindex="0" rowspan="1" colspan="1">Reference Number</th>@endif
      @if($vf('amount'))<th title="Amount" class="sorting" tabindex="0" rowspan="1" colspan="1">Amount</th>@endif
      @if($vf('created_by'))<th title="Created By" class="sorting" tabindex="0" rowspan="1" colspan="1">Created By</th>@endif
      @if($vf('updated_by'))<th title="Updated By" class="sorting" tabindex="0" rowspan="1" colspan="1">Updated By</th>@endif
      @if($vf('attach_file'))<th title="File" class="sorting_disabled" rowspan="1" colspan="1">File</th>@endif
      <th title="Actions" class="sorting_disabled" rowspan="1" colspan="1">Actions</th>
      <th tabindex="0" rowspan="1" colspan="1">
        <a class="openFilterSidebar" href="javascript:void(0);" title="Filters"> <i class="fa fa-search"></i></a>
      </th>
      <th tabindex="0" rowspan="1" colspan="1">
        <a class="openColumnControlSidebar" href="javascript:void(0);" title="Column Control"> <i class="fa fa-columns"></i></a>
      </th>
    </tr>
  </thead>
  <tbody>
    @php
    $__companySlug = \App\Support\CompanyRouteContext::slug();
    $expenseVoucherRouteParams = static function (int $id) use ($__companySlug): array {
    $params = ['id' => $id];
    if (!empty($__companySlug)) {
    $params['company_slug'] = $__companySlug;
    }
    return $params;
    };
    @endphp
    @if(isset($data) && $data->count() > 0)
    @foreach($data as $voucher)
    <tr class="text-center">
      <td>
        @php
        $voucherId = 'EXP-' . str_pad($voucher->id, 4, '0', STR_PAD_LEFT);
        @endphp
        <a href="javascript:void(0);" class="text-primary show-voucher-panel" data-action="{{ route('expenses.voucher.show', $expenseVoucherRouteParams($voucher->id)) }}" data-title="Expense Voucher #{{ $voucherId }}" data-collapse-sidebar="1" data-list-url="{{ route('expenses.list-sidebar', !empty($__companySlug) ? ['company_slug' => $__companySlug] : []) }}">{{ $voucherId }}</a>
      </td>
      @if($vf('trans_date'))<td>{{ \App\Helpers\Common::DateFormat($voucher->trans_date) }}</td>@endif
      @if($vf('trans_code'))<td>{{ $voucher->trans_code }}</td>@endif
      @if($vf('billing_month'))<td>{{ \App\Helpers\Common::MonthFormat($voucher->billing_month) }}</td>@endif
      @if($vf('reference_number'))<td>{{ $voucher->reference_number ?? 'N/A' }}</td>@endif
      @if($vf('amount'))<td class="text-end">{{ number_format($voucher->amount, 2) }}</td>@endif
      @if($vf('created_by'))<td>{{ \App\Helpers\Common::UserName($voucher->Created_By) }}</td>@endif
      @if($vf('updated_by'))<td>{{ \App\Helpers\Common::UserName($voucher->Updated_By) }}</td>@endif
      @if($vf('attach_file'))<td>
        @if($voucher->attach_file)
        @php
          $expAttachUrl = url('storage/vouchers/' . ltrim((string) $voucher->attach_file, '/'));
          $expAttachName = basename((string) $voucher->attach_file);
        @endphp
        <a href="{{ $expAttachUrl }}"
           class="btn btn-sm btn-outline-primary js-vc-doc-view"
           rel="noopener"
           data-file-url="{{ $expAttachUrl }}"
           data-file-name="{{ $expAttachName }}"
           data-file-meta="{{ $voucherId }}"
           data-file-context="{{ $voucherId }}"
           title="{{ $expAttachName }}">
          <i class="fa fa-file"></i> View
        </a>
        @else
        <span class="text-muted">-</span>
        @endif
      </td>@endif
      <td>
        <div class="dropdown">
          <button class="btn btn-text-secondary rounded-pill text-body-secondary border-0 p-2 me-n1 waves-effect" type="button" id="actiondropdown_{{ $voucher->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
            <i class="icon-base ti ti-dots icon-md text-body-secondary"></i>
          </button>
          <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $voucher->id }}">
            @include('layouts.partials.module_contract_action', [
              'module' => 'expenses',
              'recordId' => $voucher->id,
            ])
            @canany(['expenses_create', 'expenses_edit'])
            <a href="javascript:void(0);" data-size="sm" data-title="Upload Document"
                data-action="{{ route('voucher.fileupload', $expenseVoucherRouteParams($voucher->id)) }}" class="dropdown-item waves-effect show-modal">
                <i class="fa fa-file my-1"></i> Upload Document
              </a>
            @endcanany
            @can('expenses_view')
            <a href="javascript:void(0);" class="dropdown-item waves-effect show-voucher-panel" data-action="{{ route('expenses.voucher.show', $expenseVoucherRouteParams($voucher->id)) }}" data-title="Expense Voucher #{{ $voucherId }}" data-collapse-sidebar="1" data-list-url="{{ route('expenses.list-sidebar', !empty($__companySlug) ? ['company_slug' => $__companySlug] : []) }}">
                <i class="fa fa-eye my-1"></i> View
              </a>
            @endcan
            @can('expenses_edit')
            <a href="javascript:void(0);" data-size="xl"
                data-title="Edit Expense Voucher {{ $voucherId }}"
                data-action="{{ route('expenses.voucher.edit', $expenseVoucherRouteParams($voucher->id)) }}"
                class="dropdown-item waves-effect show-modal">
                <i class="fa fa-edit my-1"></i> Edit
              </a>
            @endcan
            @can('expenses_delete')
            <a href="javascript:void(0);" onclick="deleteExpenseVoucher('{{ $voucher->id }}')" class="dropdown-item waves-effect text-danger">
                <i class="fa fa-trash my-1"></i> Delete
              </a>
            @endcan
          </div>
        </div>
      </td>
      <td></td>
      <td></td>
    </tr>
    @endforeach
    @else
    <tr>
      <td colspan="12" class="text-center">
        <div class="py-4">
          <i class="fa fa-info-circle text-muted"></i>
          <p class="text-muted mb-0">No expense vouchers found</p>
        </div>
      </td>
    </tr>
    @endif
  </tbody>
</table>

@if(isset($data) && method_exists($data, 'links'))
<div class="pagination-wrapper">
  {!! $data->appends(request()->query())->links('pagination') !!}
</div>
@endif

<script>
  function deleteExpenseVoucher(voucherId) {
    if (confirm('Are you sure you want to delete this expense voucher?')) {
      $.ajax({
        url: @json(route('expenses.voucher.destroy', $expenseVoucherRouteParams(0))).replace(/\/0$/, '/' + voucherId),
        type: 'DELETE',
        headers: {
          'X-Requested-With': 'XMLHttpRequest',
          Accept: 'application/json'
        },
        data: {
          _token: '{{ csrf_token() }}'
        },
        success: function(result) {
          if (typeof toastr !== 'undefined') {
            toastr.success(result.message || 'Expense voucher deleted successfully');
          } else {
            alert('Expense voucher deleted successfully');
          }
          location.reload();
        },
        error: function(xhr) {
          if (typeof toastr !== 'undefined') {
            toastr.error((xhr.responseJSON && xhr.responseJSON.message) || 'Error deleting expense voucher');
          } else {
            alert('Error deleting expense voucher');
          }
        }
      });
    }
  }

  (function runWhenJQueryReady() {
    var $ = window.jQuery || window.$;
    if (typeof $ === 'undefined') {
      setTimeout(runWhenJQueryReady, 50);
      return;
    }
    $(document).ready(function() {
      var attempts = 0;
      var maxAttempts = 10;

      function tryInitialize() {
        attempts++;

        if (typeof bootstrap !== 'undefined' && bootstrap.Dropdown) {
          var dropdownElementList = [].slice.call(document.querySelectorAll('.dropdown-toggle'));
          dropdownElementList.map(function(dropdownToggleEl) {
            try {
              return new bootstrap.Dropdown(dropdownToggleEl);
            } catch (e) {
              return null;
            }
          }).filter(Boolean);
        } else if (attempts < maxAttempts) {
          setTimeout(tryInitialize, 100);
        }
      }

      setTimeout(tryInitialize, 100);
    });
  })();
</script>