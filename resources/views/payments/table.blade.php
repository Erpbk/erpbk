@php
  $listTable = $listTable ?? false;
@endphp
<table class="table{{ $listTable ? '' : ' dataTable' }}{{ $listTable ? '' : ' no-footer' }}" id="dataTableBuilder">
    <thead>
        <tr id="rlHead">
            <th title="Date of Payment" class="sorting" tabindex="0">Date of Payment<span class="ar">⇅</span></th>
            <th title="Billing Month" class="sorting" tabindex="0">Billing Month<span class="ar">⇅</span></th>
            <th title="Voucher" class="sorting" tabindex="0">Voucher<span class="ar">⇅</span></th>
            <th title="Reference" class="sorting" tabindex="0">Reference<span class="ar">⇅</span></th>
            <th title="Sender" class="sorting" tabindex="0">Sender<span class="ar">⇅</span></th>
            <th title="Description" class="sorting desc" tabindex="0">Description<span class="ar">⇅</span></th>
            <th title="Receiver" class="sorting" tabindex="0">Receiver<span class="ar">⇅</span></th>
            <th title="Amount" class="sorting" tabindex="0">Amount<span class="ar">⇅</span></th>
            <th title="Attachment" class="sorting" tabindex="0">Attachment<span class="ar">⇅</span></th>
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
        $voucherFileParams = static function ($voucherId) use ($__companySlug): array {
            return array_filter([
                'id' => $voucherId,
                'company_slug' => $__companySlug,
            ]);
        };
        $listSidebarParams = array_filter(['company_slug' => $__companySlug]);
        @endphp
        @forelse($data as $payment)
        @php
            $voucherId = $payment->voucher_id;
            $voucherType = $payment->voucher->voucher_type ?? 'PV';
            $voucherLabel = $voucherType . '-' . $voucherId;
            $paymentPendingDeletion = record_is_pending_deletion($payment)
                || ($payment->voucher && record_is_pending_deletion($payment->voucher));
            $pendingDeletionModel = record_is_pending_deletion($payment)
                ? $payment
                : ($payment->voucher ?? $payment);
            $isRiderPaymentRow = strcasecmp((string) optional($payment->payeeAccount)->ref_name, 'Rider') === 0
                || (bool) preg_match('/RINV/i', (string) ($payment->reference ?? '').' '.($payment->description ?? ''));
            $isEmployeePaymentRow = strcasecmp((string) optional($payment->payeeAccount)->ref_name, 'employee') === 0
                || (($payment->resource_links['invoice_type'] ?? null) === 'employee')
                || (bool) preg_match('/EMP[_-]?INV/i', (string) ($payment->reference ?? '').' '.($payment->description ?? ''));
            $isVatPaymentRow = (($payment->resource_links['invoice_type'] ?? null) === 'vat_return')
                || strcasecmp((string) optional($payment->voucher)->voucher_type, 'VP') === 0
                || (bool) preg_match('/VTR-?/i', (string) ($payment->reference ?? '').' '.($payment->description ?? ''));
            $usesPaymentDocument = $isRiderPaymentRow || $isEmployeePaymentRow || $isVatPaymentRow;
            $viewVoucherAction = $usesPaymentDocument
                ? route('payments.show', array_filter(['payment' => $payment->id, 'company_slug' => $__companySlug]))
                : ($voucherId ? route('vouchers.show', $voucherShowParams($voucherId)) : null);
            $riderVoucherLabel = match ((string) ($payment->payment_kind ?? '')) {
                'salary_payment', 'payment' => 'Salary Payment',
                'c3' => 'C3',
                'advance_payment', 'advance_loan' => 'Advance Payment',
                default => 'Payment Voucher',
            };
            $viewVoucherTitle = $isVatPaymentRow
                ? ('VAT Payment '.($payment->reference ?: $voucherLabel))
                : ($isEmployeePaymentRow
                    ? ($riderVoucherLabel.' '.($payment->reference ?: $voucherLabel))
                    : ($isRiderPaymentRow
                        ? ($riderVoucherLabel.' '.($payment->reference ?: $voucherLabel))
                        : ('Payment Voucher '.$voucherLabel)));
        @endphp
        <tr class="{{ $paymentPendingDeletion ? 'table-warning' : '' }}" data-id="{{ $payment->id }}">
            <td>
                {{ \App\Helpers\Common::DateFormat($payment->date_of_payment) }}
                @if($paymentPendingDeletion)
                @include('delete_requests._pending_badge', ['model' => $pendingDeletionModel])
                @endif
            </td>
            <td>{{ \App\Helpers\Common::MonthFormat($payment->billing_month) }}</td>
            <td>
                @if($viewVoucherAction)
                <a href="javascript:void(0);"
                    data-action="{{ $viewVoucherAction }}"
                    class="text-primary show-voucher-panel"
                    data-title="{{ $viewVoucherTitle }}"
                    data-collapse-sidebar="1"
                    data-list-url="{{ route('vouchers.list-sidebar', $listSidebarParams) }}">
                    {{ $voucherLabel }}
                </a>
                @else
                -
                @endif
            </td>
            <td>{{ $payment->reference ?? '-' }}</td>
            <td>{{ $payment->payer_account }}</td>
            <td class="desc">{{ $payment->description }}</td>
            <td>{{ $payment->payeeAccount->account_code . '-' . $payment->payeeAccount->name }}</td>
            <td>{{ \App\Helpers\Currency::format($payment->amount) }}</td>
            <td>
                @if($payment->attachment)
                <a href="{{ url('storage/vouchers/' . $payment->attachment) }}" class="btn btn-sm btn-outline-primary" target="_blank">
                    <i class="fa fa-file"></i> View
                </a>
                @else
                -
                @endif
            </td>
            <td>
                @if($paymentPendingDeletion)
                @include('delete_requests._locked_cell', ['model' => $pendingDeletionModel])
                @else
                <div class="dropdown">
                    <button class="rl-dots" type="button" id="actiondropdown_{{ $payment->id }}" data-bs-toggle="dropdown" aria-haspopup="true" aria-expanded="false" aria-label="Row actions">⋯</button>
                    <div class="dropdown-menu dropdown-menu-end" aria-labelledby="actiondropdown_{{ $payment->id }}">
                        @if($viewVoucherAction)
                        @can('voucher_view')
                        <a href="javascript:void(0);"
                            class="dropdown-item waves-effect show-voucher-panel"
                            data-action="{{ $viewVoucherAction }}"
                            data-title="{{ $viewVoucherTitle }}"
                            data-collapse-sidebar="1"
                            data-list-url="{{ route('vouchers.list-sidebar', $listSidebarParams) }}">
                            <i class="fa fa-eye my-1"></i> View Voucher
                        </a>
                        @endcan
                        @php
                            $canUploadPaymentDoc = collect(['PAY', 'COD', 'PN', 'INC', 'VC', 'AL'])
                                ->contains(fn ($code) => \App\Support\RiderVoucherPermissions::canUpload($code))
                                || user_can('voucher_create')
                                || user_can('voucher_edit')
                                || user_can('vouchers_create')
                                || user_can('vouchers_edit')
                                || user_can('cash_&_banks_payments_create')
                                || user_can('cash_&_banks_payments_edit')
                                || user_can('employees_payments_create')
                                || user_can('employees_payments_edit')
                                || user_can('customers_payments_create')
                                || user_can('customers_payments_edit')
                                || user_can('sims_payments_create')
                                || user_can('sims_payments_edit')
                                || user_can('leasing_companies_payments_create')
                                || user_can('leasing_companies_payments_edit')
                                || user_can('suppliers_payments_create')
                                || user_can('suppliers_payments_edit');
                        @endphp
                        @if($voucherId && $canUploadPaymentDoc)
                        <a href="javascript:void(0);"
                            data-size="sm"
                            data-title="Upload Document"
                            data-action="{{ route('voucher.fileupload', $voucherFileParams($voucherId)) }}"
                            class="dropdown-item waves-effect show-modal">
                            <i class="fa fa-file my-1"></i> Upload Document
                        </a>
                        @endif
                        @endif
                        @canany([
                        'cash_&_banks_payments_create',
                        'employees_payments_create',
                        'customers_payments_create',
                        'riders_payments_create',
                        'sims_payments_create',
                        'leasing_companies_payments_create',
                        'suppliers_payments_create',
                        ])
                        @if(!str_contains((string) $payment->reference, 'LCI') && !str_contains((string) $payment->reference, 'SUP'))
                        <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Add New Payment (Cloned From PV-{{ $payment->voucher_id }})" data-action="{{ route('payments.clone', $payment->id) }}">
                            <i class="fa fa-copy my-1"></i> Clone Payment
                        </a>
                        @endif
                        @endcanany
                        @canany([
                        'cash_&_banks_payments_edit',
                        'employees_payments_edit',
                        'customers_payments_edit',
                        'riders_payments_edit',
                        'sims_payments_edit',
                        'leasing_companies_payments_edit',
                        'suppliers_payments_edit',
                        ])
                        @if(!\App\Models\Cheques::linkedIdForDocument($payment))
                        <a href="javascript:void(0);" class="dropdown-item waves-effect show-modal" data-size="xl" data-title="Update Payment Details" data-action="{{ route('payments.edit', $payment->id) }}">
                            <i class="fa fa-edit my-1"></i> Edit
                        </a>
                        @endif
                        @endcanany
                        @canany([
                        'cash_&_banks_payments_delete',
                        'employees_payments_delete',
                        'customers_payments_delete',
                        'riders_payments_delete',
                        'sims_payments_delete',
                        'leasing_companies_payments_delete',
                        'suppliers_payments_delete',
                        ])
                        <a href="javascript:void(0);" class="dropdown-item waves-effect delete-payment"
                            data-url="{{ route('payments.destroy', $payment->id) }}">
                            <i class="fa fa-trash my-1"></i> Delete
                        </a>
                        @endcanany
                    </div>
                </div>
                @endif
            </td>
        </tr>
        @empty
        <tr>
            <td colspan="10" class="rl-empty text-center">No payments match this search.</td>
        </tr>
        @endforelse
    </tbody>
</table>
@if(!$listTable && ($showPagination ?? true) && method_exists($data, 'links'))
{!! $data->links('pagination', ['itemLabel' => $paginationItemLabel ?? 'payments']) !!}
@endif

@push('page-scripts')
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    $(document).ready(function() {
        $(document).on('click', '.delete-payment', function(e) {
            e.preventDefault();
            const url = $(this).data('url');
            const deleteApprovalEnabled = @json(delete_approval_enabled());

            Swal.fire({
                title: deleteApprovalEnabled ? 'Submit delete request?' : 'Are you sure?',
                text: deleteApprovalEnabled
                    ? 'This payment voucher will stay visible as Pending Deletion until an administrator approves.'
                    : "You won't be able to revert this!",
                icon: 'warning',
                showCancelButton: true,
                confirmButtonColor: '#3085d6',
                cancelButtonColor: '#d33',
                confirmButtonText: deleteApprovalEnabled ? 'Yes, submit request' : 'Yes, delete it!'
            }).then((result) => {
                if (result.isConfirmed) {
                    $.ajax({
                        url: url,
                        type: 'DELETE',
                        headers: {
                            'X-Requested-With': 'XMLHttpRequest',
                            Accept: 'application/json'
                        },
                        data: {
                            _token: '{{ csrf_token() }}'
                        },
                        success: function(response) {
                            const pending = !!(response && response.pending_deletion);
                            Swal.fire(
                                pending ? 'Request submitted' : 'Deleted!',
                                response?.message || (pending
                                    ? 'Delete request submitted and awaiting administrator approval.'
                                    : 'Payment has been deleted.'),
                                pending ? 'info' : 'success'
                            ).then(() => {
                                location.reload();
                            });
                        },
                        error: function(xhr) {
                            Swal.fire(
                                'Error!',
                                'Failed to delete Payment. ' + (xhr.responseJSON?.message || xhr.statusText || 'Unknown error'),
                                'error'
                            );
                        }
                    });
                }
            });
        });
    });
</script>
@include('delete_requests._pending_table_script', ['items' => $data])
@endpush
