@php
  $listTable = $listTable ?? false;
@endphp
<table class="table{{ $listTable ? '' : ' dataTable' }}{{ $listTable ? '' : ' no-footer' }}" id="dataTableBuilder">
    <thead>
        <tr id="rlHead">
            <th title="Reference" class="sorting" tabindex="0">Reference<span class="ar">⇅</span></th>
            <th title="Sender" class="sorting" tabindex="0">Sender<span class="ar">⇅</span></th>
            <th title="Receiver" class="sorting" tabindex="0">Receiver<span class="ar">⇅</span></th>
            <th title="Amount" class="sorting" tabindex="0">Amount<span class="ar">⇅</span></th>
            <th title="Voucher" class="sorting" tabindex="0">Voucher<span class="ar">⇅</span></th>
            <th title="Attachment" class="sorting" tabindex="0">Attachment<span class="ar">⇅</span></th>
            <th title="Date of Receipt" class="sorting" tabindex="0">Date of Receipt<span class="ar">⇅</span></th>
            <th title="Billing Month" class="sorting" tabindex="0">Billing Month<span class="ar">⇅</span></th>
            <th title="Description" class="sorting desc" tabindex="0">Description<span class="ar">⇅</span></th>
            <th title="Actions" class="nosort" tabindex="0">Actions</th>
        </tr>
    </thead>
    <tbody id="rlBody">
        @php
          $__companySlug = \App\Support\CompanyRouteContext::slug();
          $voucherShowParams = static function ($voucherId) use ($__companySlug): array {
            $params = ['voucher' => $voucherId];
            if (!empty($__companySlug)) {
              $params['company_slug'] = $__companySlug;
            }
            return $params;
          };
        @endphp
        @forelse($data as $receipt)
        <tr data-id="{{ $receipt->id }}">
            <td>{{ $receipt->reference ?? '-' }}</td>
            <td>{{ $receipt->payerAccount->account_code . '-' . $receipt->payerAccount->name }}</td>
            <td>{{ $receipt->payeeAccount->account_code . '-' . $receipt->payeeAccount->name }}</td>
            <td>{{ \App\Helpers\Currency::format($receipt->amount) }}</td>
            <td>
                <a href="javascript:void(0);"
                    data-action="{{ route('receipts.show', array_filter(['receipt' => $receipt->id, 'company_slug' => $__companySlug])) }}"
                    class="text-primary show-voucher-panel"
                    data-title="Receipt Voucher {{ optional($receipt->voucher)->voucher_type ?? 'RV' }}-{{ $receipt->voucher_id }}"
                    data-collapse-sidebar="1">
                    {{ (optional($receipt->voucher)->voucher_type ?? 'RV') . '-' . $receipt->voucher_id }}
                </a>
            </td>
            <td>
                @if($receipt->attachment)
                    <a href="{{ url('storage/vouchers/' . $receipt->attachment) }}" class="btn btn-sm btn-outline-primary" target="_blank">
                        <i class="fa fa-file"></i> View
                    </a>
                @else
                    -
                @endif
            </td>
            <td>{{ \App\Helpers\Common::DateFormat($receipt->date_of_receipt) }}</td>
            <td>{{ \App\Helpers\Common::MonthFormat($receipt->billing_month) }}</td>
            <td class="desc">{{ $receipt->description }}</td>
            <td>
                <div class="dropdown">
                    <button class="rl-dots" type="button" id="actiondropdown_{{ $receipt->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $receipt->id }}">
                        <a href="javascript:void(0);"
                            class="dropdown-item waves-effect show-voucher-panel"
                            data-action="{{ route('receipts.show', array_filter(['receipt' => $receipt->id, 'company_slug' => $__companySlug])) }}"
                            data-title="Receipt Voucher {{ (optional($receipt->voucher)->voucher_type ?? 'RV') . '-' . $receipt->voucher_id }}"
                            data-collapse-sidebar="1">
                            <i class="fa fa-eye my-1"></i> View
                        </a>
                        @canany([
                            'cash_&_banks_receipts_create',
                            'customers_payments_create',
                            'leasing_companies_payments_create',
                            'bike_on_rent_payments_create',
                            'garages_payments_create',
                        ])
                            @if(!str_contains($receipt->reference, 'CI-') && !str_contains($receipt->reference, 'LBI-'))
                            <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Add New Receipt (Cloned From RV-{{ $receipt->voucher_id }})" data-action="{{ route('receipts.clone', $receipt->id) }}">
                                <i class="fa fa-copy my-1"></i> Clone Receipt
                            </a>
                            @endif
                        @endcanany
                        @canany([
                            'cash_&_banks_receipts_edit',
                            'customers_payments_edit',
                            'leasing_companies_payments_edit',
                            'bike_on_rent_payments_edit',
                            'garages_payments_edit',
                        ])
                            @if(!\App\Models\Cheques::linkedIdForDocument($receipt))
                            <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Update Receipt Details" data-action="{{ route('receipts.edit', $receipt->id) }}">
                                <i class="fa fa-edit my-1"></i> Edit
                            </a>
                            @endif
                        @endcanany
                        @canany([
                            'cash_&_banks_receipts_delete',
                            'customers_payments_delete',
                            'leasing_companies_payments_delete',
                            'bike_on_rent_payments_delete',
                            'garages_payments_delete',
                        ])
                        <a href="javascript:void(0);" class="dropdown-item waves-effect delete-receipt"
                            data-url="{{ route('receipts.destroy', $receipt->id) }}">
                            <i class="fa fa-trash my-1"></i> Delete
                        </a>
                        @endcanany
                    </div>
                </div>
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="10" class="rl-empty text-center">No receipts match this search.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@if(!$listTable && ($showPagination ?? true) && method_exists($data, 'links'))
{!! $data->links('components.list-pagination', ['paginator' => $data, 'entityLabel' => $paginationItemLabel ?? 'receipts']) !!}
@endif

@push('page-scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function(){
        $(document).on('click', '.delete-receipt', function(e) {
            e.preventDefault();
            const url = $(this).data('url');

            Swal.fire({
                title: 'Are you sure?',
                text: "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            Swal.fire(
                                'Deleted!',
                                'Receipt has been deleted.',
                                'success'
                            ).then(() => {
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Error!',
                                'Failed to delete Receipt. ' + (xhr.responseJSON?.message || xhr.statusText || 'Unknown error'),
                                'error'
                            );
                        }
                    });
                }
            });
        });
    });
</script>
@endpush
