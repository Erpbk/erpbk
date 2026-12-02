{{-- Soft-nav fragment hook: future partials return this view alone. --}}
@php
  $canEdit = user_can('cash_&_banks_banks_edit') || auth()->user()->can('cash_&_banks_banks_edit');
  $bankFieldKeys = array_values(array_filter(
    \App\Support\BankFormLayout::userFacingFieldKeys(),
    static fn ($col) => field_visible('bank', (string) $col)
  ));

  // Keep branch immediately above notes on the information tab.
  $hasBranch = in_array('branch_id', $bankFieldKeys, true);
  $orderedKeys = array_values(array_filter($bankFieldKeys, static fn ($col) => $col !== 'branch_id'));
  if ($hasBranch) {
    $notesIdx = array_search('notes', $orderedKeys, true);
    if ($notesIdx === false) {
      $orderedKeys[] = 'branch_id';
    } else {
      array_splice($orderedKeys, $notesIdx, 0, ['branch_id']);
    }
  }
  $bankFieldKeys = $orderedKeys;
@endphp
<style>
  /*
   * Notes: half-width (col-6) AND start on a new row (column 1),
   * so it never shares a leftover cell with the previous field.
   */
  .bank-prof.rider-prof .rider-info-section .rider-info-field.is-half-row,
  .bank-prof.rider-prof .rider-info-section .rider-info-field.is-half-row.is-multiline {
    grid-column: 1 / span 2 !important;
  }
  .bank-prof.rider-prof .rider-info-section .rider-info-field.is-half-row .rider-info-field-value {
    display: block !important;
    align-items: flex-start !important;
    white-space: pre-wrap !important;
    overflow: visible !important;
    text-overflow: unset !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
    min-height: 38px !important;
    line-height: 1.45 !important;
  }
  .bank-prof.rider-prof .rider-info-section .rider-info-field.is-half-row .rider-info-field-value span {
    display: block !important;
    white-space: pre-wrap !important;
    word-break: break-word !important;
    overflow-wrap: anywhere !important;
  }
  /* Header Edit = same size as toolbar Back (rider-btn), without the tall ::after chip */
  .bank-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn {
    margin-left: auto;
    flex-shrink: 0;
    z-index: 1;
    gap: 6px !important;
    padding: 7px 12px !important;
    font-size: 13.5px !important;
    font-weight: 700 !important;
    line-height: 1.2 !important;
    border-radius: 10px !important;
    min-height: 0 !important;
    height: 34px !important;
    box-sizing: border-box !important;
  }
  .bank-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn > i,
  .bank-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn > .ti {
    font-size: 15px !important;
  }
  /* Keep the same blue bottom border chip as toolbar Back */
  .bank-prof.rider-prof .rider-info-section .rider-info-group > .card > .card-header .rider-btn::after {
    content: "" !important;
    display: block !important;
    position: absolute !important;
    left: -1px !important;
    right: -1px !important;
    bottom: -1px !important;
    height: 9px !important;
    border: 0 !important;
    border-bottom: 4px solid #2563EB !important;
    border-left: 1.5px solid #2563EB !important;
    border-right: 1.5px solid #2563EB !important;
    border-radius: 0 0 10px 10px !important;
    pointer-events: none !important;
  }
  @media (max-width: 575.98px) {
    .bank-prof.rider-prof .rider-info-section .rider-info-field.is-half-row,
    .bank-prof.rider-prof .rider-info-section .rider-info-field.is-half-row.is-multiline {
      grid-column: 1 / -1 !important;
    }
  }
</style>
<div data-soft-nav-fragment="banks-information">
  <div class="rider-info-group" data-rfp-entity="bank">
    <div class="card mb-4">
      <div class="card-header">
        <div class="d-flex justify-content-between align-items-center w-100 gap-2">
          <div class="d-flex align-items-center gap-3 min-w-0">
            <div class="rider-hic" aria-hidden="true"><i class="ti ti-building-bank"></i></div>
            <div class="rider-htt min-w-0">
              <b>Bank Information</b>
              <span>{{ $banks->name }} · account details</span>
            </div>
          </div>
          @if($canEdit)
            <a href="{{ route('banks.edit', $banks->id) }}" class="rider-btn">
              <i class="ti ti-pencil"></i>Edit
            </a>
          @endif
        </div>
      </div>
      <div class="card-body">
        <div class="rider-info-fields">
          @foreach($bankFieldKeys as $col)
            @php
              $label = \App\Support\BankFormLayout::labelForFieldKey($col);
              if ($col === 'status') {
                $value = ((int) $banks->status === 1) ? 'Active' : 'Inactive';
              } elseif ($col === 'branch_id') {
                $value = $banks->branch_name ?? $banks->branch_id;
              } elseif ($col === 'balance') {
                $value = strip_tags((string) \App\Helpers\Currency::format((float) ($banks->balance ?? 0), 2));
              } else {
                $value = data_get($banks, $col);
              }
              if ($value === null || $value === '') {
                $value = '—';
              }
              $isNotesLike = in_array($col, ['notes', 'narration', 'description'], true)
                || str_contains(strtolower($label), 'narration')
                || str_contains(strtolower($label), 'note');
              $fieldClasses = 'rider-info-field';
              if ($isNotesLike) {
                // Half width (col-6), forced onto its own new row.
                $fieldClasses .= ' is-half-row';
              }
            @endphp
            <div class="{{ $fieldClasses }}">
              <label>{{ $label }}</label>
              <div class="rider-info-field-value">
                <span>{{ $value }}</span>
              </div>
            </div>
          @endforeach
        </div>
      </div>
    </div>
  </div>
</div>
