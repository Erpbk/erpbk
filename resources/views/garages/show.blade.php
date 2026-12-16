@extends('garages.view')

@section('page_content')
@php
  $garages = $garages ?? $garage ?? null;
  $vf = static fn (string $f): bool => field_visible('garage', $f);
  $isActive = ((int) ($garages->status ?? 0) === 1 || $garages->status === 'Active' || $garages->status === true);
  $garageType = (($garages->garage_type ?? 'external') === 'internal') ? 'Internal' : 'External';
  if (filled($garages->branch_id)) {
    $branchLabel = company_table('branches')->where('id', $garages->branch_id)->value('name')
      ?? $garages->branch_id;
  } else {
    $branchLabel = 'All';
  }
  $canEdit = auth()->user()->can('garages_garage_edit');

  $detailFields = [];
  if ($vf('garage_type')) {
    $detailFields[] = ['label' => 'Garage Type', 'value' => $garageType];
  }
  if ($vf('name')) {
    $detailFields[] = ['label' => 'Garage Name', 'value' => $garages->name];
  }
  if ($vf('contact_person')) {
    $detailFields[] = ['label' => 'Contact Person', 'value' => $garages->contact_person];
  }
  if ($vf('contact_number')) {
    $detailFields[] = ['label' => 'Contact Number', 'value' => $garages->contact_number];
  }
  if ($vf('address')) {
    $detailFields[] = ['label' => 'Address', 'value' => $garages->address];
  }
  if ($vf('branch_id') || $vf('branch')) {
    $detailFields[] = ['label' => 'Company Branch', 'value' => $branchLabel];
  }
  if ($vf('detail')) {
    $detailFields[] = ['label' => 'Detail', 'value' => $garages->detail, 'multiline' => true];
  }
  if ($vf('status')) {
    $detailFields[] = ['label' => 'Status', 'value' => $isActive ? 'Active' : 'Inactive'];
  }
@endphp

<div class="rider-info-group" data-rfp-entity="garage">
  <div class="card mb-4">
    <div class="card-header">
      <div class="d-flex justify-content-between align-items-center w-100 gap-2">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="rider-hic" aria-hidden="true"><i class="ti ti-building-warehouse"></i></div>
          <div class="rider-htt min-w-0">
            <b>Garage Information</b>
            <span>{{ $garages->name }} · account details</span>
          </div>
        </div>
        @if($canEdit)
        <a href="javascript:void(0);"
           class="rider-btn show-modal"
           data-size="xl"
           data-title="Edit Garage"
           data-action="{{ route('garages.edit', $garages->id) }}">
          <i class="ti ti-pencil"></i>Edit
        </a>
        @endif
      </div>
    </div>
    <div class="card-body">
      <div class="rider-info-fields">
        @forelse($detailFields as $field)
        <div class="rider-info-field{{ !empty($field['multiline']) ? ' is-half-row is-multiline' : '' }}">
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
@endsection
