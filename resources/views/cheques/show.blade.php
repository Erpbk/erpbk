@php
    $panelNumber = $chequeNo ?? ($cheque->cheque_number ?? '—');
    $panelAmount = \App\Helpers\Currency::formatPlain((float) ($amount ?? $cheque->amount ?? 0), 2);
@endphp

<div class="controls no-print">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 w-100">
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <strong>{{ $panelNumber }}</strong>
            @if(!empty($moduleBadge))
                <span class="badge bg-label-primary">{{ $moduleBadge }}</span>
            @endif
            @include('delete_requests._pending_badge', ['model' => $cheque])
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            @can('cash_&_banks_cheques_edit')
            <a href="javascript:void(0);"
               class="action-btn show-modal"
               data-size="lg"
               data-title="Edit {{ $typeLabel ?? 'Cheque' }} Cheque"
               data-action="{{ route('cheques.edit', $cheque->id) }}"
               data-collapse-sidebar="1">
                <i class="ti ti-edit"></i><span>Edit</span>
            </a>
            <a href="javascript:void(0);"
               class="action-btn show-modal"
               data-size="xl"
               data-title="Change Status"
               data-action="{{ route('cheques.status-form', $cheque->id) }}"
               data-collapse-sidebar="1">
                <i class="ti ti-refresh"></i><span>Status</span>
            </a>
            @endcan
            <button type="button" class="action-btn js-print-modal-content">
                <i class="ti ti-printer"></i><span>Print</span>
            </button>
        </div>
    </div>
</div>

@include('cheques._cheque_top_view_cards')

@include('cheques.partials.document_body')

<div id="voucher-panel-current"
     data-number="{{ $panelNumber }}"
     data-amount="{{ $panelAmount }}"
     style="display:none;"
     aria-hidden="true"></div>
