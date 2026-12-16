@php
  $garageIsActive = isset($garages)
    ? ((int) ($garages->status ?? 0) === 1 || $garages->status === 'Active' || $garages->status === true)
    : true;
@endphp

<div class="rider-dz-card rider-dz-details">
  <h4><span>Garage details</span></h4>
  <div class="rider-dz-in rider-dz-details-body">
    <div class="row g-3 text-start">
      <div class="form-group col-md-4">
        {!! Form::label('name', 'Garage Name', ['class' => 'form-label required']) !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 255, 'required']) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('contact_person', 'Contact Person', ['class' => 'form-label']) !!}
        {!! Form::text('contact_person', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('contact_number', 'Contact Number', ['class' => 'form-label']) !!}
        {!! Form::text('contact_number', null, ['class' => 'form-control', 'maxlength' => 100]) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('address', 'Address', ['class' => 'form-label']) !!}
        {!! Form::text('address', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('garage_type', 'Garage Type', ['class' => 'form-label required']) !!}
        @if(isset($garages))
        <select class="form-control" disabled>
          <option value="internal" {{ ($garages->garage_type ?? 'external') === 'internal' ? 'selected' : '' }}>Internal</option>
          <option value="external" {{ ($garages->garage_type ?? 'external') === 'external' ? 'selected' : '' }}>External</option>
        </select>
        <small class="text-muted d-block mt-1">Garage type cannot be changed after creation (linked chart account).</small>
        @else
        {!! Form::select('garage_type', [
          'internal' => 'Internal',
          'external' => 'External',
        ], old('garage_type', 'external'), ['class' => 'form-control select2', 'id' => 'garage_type', 'required' => true]) !!}
        @endif
      </div>
      <div class="form-group col-md-4">
        {!! Form::label('branch_id', 'Company Branch', ['class' => 'form-label required']) !!}
        {!! Form::select('branch_id', auth()->user()->branchDropdown(true), null, ['class' => 'form-control select2', 'id' => 'branch_id']) !!}
      </div>
      <div class="col-12">
        <div class="alert alert-warning mb-0 py-2 px-3 small">
          Select <b>All</b> in Branch if this garage is used by all or multiple company branches.
        </div>
      </div>
      <div class="form-group col-12">
        {!! Form::label('detail', 'Detail', ['class' => 'form-label']) !!}
        {!! Form::textarea('detail', null, ['class' => 'form-control', 'maxlength' => 65535, 'rows' => 3]) !!}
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
          <input type="checkbox" name="status" id="status" class="form-check-input" value="1" @checked($garageIsActive) />
          <label for="status" class="form-check-label">Is Active</label>
        </div>
        <small class="text-muted">Inactive garages stay in the list but are flagged as inactive.</small>
      </div>
    </div>
  </div>
</div>
