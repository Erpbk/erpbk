@extends('Suppliers.view')

@section('page_content')
@php
  $vf = static fn (string $f): bool => field_visible('supplier', $f);
  $isActive = ((int) ($supplier->status ?? 0) === 1 || $supplier->status === 'Active' || $supplier->status === true);
  $phone = $supplier->contact_number ?? $supplier->phone ?? null;
  if (filled($supplier->branch_id)) {
    $branchLabel = company_table('branches')->where('id', $supplier->branch_id)->value('name')
      ?? $supplier->branch_id;
  } else {
    $branchLabel = 'All';
  }
  $canEdit = auth()->user()->can('suppliers_supplier_edit');

  $detailFields = [];
  if ($vf('name')) {
    $detailFields[] = ['label' => 'Supplier Name', 'value' => $supplier->name];
  }
  if ($vf('email')) {
    $detailFields[] = ['label' => 'Email', 'value' => $supplier->email];
  }
  if ($vf('phone') || $vf('contact_number')) {
    $detailFields[] = ['label' => 'Phone', 'value' => $phone];
  }
  if ($vf('company_name')) {
    $detailFields[] = ['label' => 'Company Name', 'value' => $supplier->company_name ?? null];
  }
  if ($vf('address')) {
    $detailFields[] = ['label' => 'Address', 'value' => $supplier->address];
  }
  if ($vf('branch_id') || $vf('branch')) {
    $detailFields[] = ['label' => 'Company Branch', 'value' => $branchLabel];
  }
  if ($vf('tax_number')) {
    $detailFields[] = ['label' => 'TRN', 'value' => $supplier->tax_number];
  }
  if ($vf('status')) {
    $detailFields[] = ['label' => 'Status', 'value' => $isActive ? 'Active' : 'Inactive'];
  }

  $termsLabel = $supplier->terms_and_conditions_label ?: 'Terms & Conditions';
  $noteLabel = $supplier->invoice_note_label ?: 'Invoice Note';
  $hasInvoiceDefaults = filled($supplier->terms_and_conditions)
    || filled($supplier->invoice_note)
    || filled($supplier->terms_and_conditions_label)
    || filled($supplier->invoice_note_label);
@endphp

<div class="rider-info-group" data-rfp-entity="supplier">
  <div class="card mb-4">
    <div class="card-header">
      <div class="d-flex justify-content-between align-items-center w-100 gap-2">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="rider-hic" aria-hidden="true"><i class="ti ti-truck"></i></div>
          <div class="rider-htt min-w-0">
            <b>Supplier Information</b>
            <span>{{ $supplier->name }} · account details</span>
          </div>
        </div>
        @if($canEdit)
        <a href="javascript:void(0);"
           class="rider-btn show-modal"
           data-size="xl"
           data-title="Edit Supplier"
           data-action="{{ route('suppliers.edit', $supplier->id) }}">
          <i class="ti ti-pencil"></i>Edit
        </a>
        @endif
      </div>
    </div>
    <div class="card-body">
      <div class="rider-info-fields">
        @forelse($detailFields as $field)
        <div class="rider-info-field">
          <label>{{ $field['label'] }}</label>
          <div class="rider-info-field-value">
            <span>{{ filled($field['value']) ? $field['value'] : '—' }}</span>
          </div>
        </div>
        @empty
        <div class="rider-info-field is-full-row">
          <label>Details</label>
          <div class="rider-info-field-value"><span>No visible fields configured.</span></div>
        </div>
        @endforelse
      </div>
    </div>
  </div>
</div>

@if($hasInvoiceDefaults)
<div class="rider-info-group" data-rfp-entity="supplier">
  <div class="card mb-4">
    <div class="card-header">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-file-invoice"></i></div>
        <div class="rider-htt min-w-0">
          <b>Invoice Defaults</b>
          <span>Terms and notes used on supplier invoices</span>
        </div>
      </div>
    </div>
    <div class="card-body">
      <div class="rider-info-fields">
        <div class="rider-info-field is-half-row is-multiline">
          <label>{{ $termsLabel }}</label>
          <div class="rider-info-field-value">
            <span>{{ filled($supplier->terms_and_conditions) ? $supplier->terms_and_conditions : '—' }}</span>
          </div>
        </div>
        <div class="rider-info-field is-half-row is-multiline">
          <label>{{ $noteLabel }}</label>
          <div class="rider-info-field-value">
            <span>{{ filled($supplier->invoice_note) ? $supplier->invoice_note : '—' }}</span>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endif
@endsection
