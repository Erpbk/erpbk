@php
  $supplierIsActive = isset($supplier)
    ? ((int) ($supplier->status ?? 0) === 1 || $supplier->status === 'Active' || $supplier->status === true)
    : true;
@endphp

<div class="rider-dz-card rider-dz-details">
  <h4><span>Supplier details</span></h4>
  <div class="rider-dz-in rider-dz-details-body">
    <div class="row g-3 text-start">
      <div class="form-group col-md-4">
        {!! Form::label('name', 'Supplier Name', ['class' => 'form-label required']) !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 255, 'required']) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('phone', 'Phone', ['class' => 'form-label required']) !!}
        {!! Form::text('phone', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('email', 'Email', ['class' => 'form-label required']) !!}
        {!! Form::email('email', null, ['class' => 'form-control', 'maxlength' => 100, 'required']) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('company_name', 'Company Name', ['class' => 'form-label required']) !!}
        {!! Form::text('company_name', null, ['class' => 'form-control', 'maxlength' => 200, 'required']) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('address', 'Address', ['class' => 'form-label required']) !!}
        {!! Form::text('address', null, ['class' => 'form-control', 'maxlength' => 200, 'required']) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('branch_id', 'Company Branch', ['class' => 'form-label required']) !!}
        {!! Form::select('branch_id', auth()->user()->branchDropdown(true), null, ['class' => 'form-control select2', 'id' => 'branch_id']) !!}
      </div>
      <div class="col-12">
        <div class="alert alert-warning mb-0 py-2 px-3 small">
          Select <b>All</b> in Branch if this supplier is used by all or multiple company branches.
        </div>
      </div>
    </div>
  </div>
</div>

<div class="rider-dz-card rider-dz-details mt-3">
  <h4><span>Status</span></h4>
  <div class="rider-dz-in rider-dz-details-body">
    <div class="row g-3 text-start">
      <div class="form-group col-md-6">
        <label class="form-label" for="status">Status</label>
        <div class="form-check mt-2">
          <input type="hidden" name="status" value="2" />
          <input type="checkbox" name="status" id="status" class="form-check-input" value="1" @checked($supplierIsActive) />
          <label for="status" class="form-check-label">Is Active</label>
        </div>
        <small class="text-muted">Inactive suppliers stay in the list but are flagged as inactive.</small>
      </div>
    </div>
  </div>
</div>

<div class="rider-dz-card rider-dz-details mt-3">
  <h4><span>Invoice defaults</span></h4>
  <div class="rider-dz-in rider-dz-details-body">
    <div class="row g-3 text-start">
      @include('invoices.partials.party_invoice_note_fields', [
        'party' => $supplier ?? null,
        'defaultsModule' => 'supplier_invoices',
      ])
    </div>
  </div>
</div>
