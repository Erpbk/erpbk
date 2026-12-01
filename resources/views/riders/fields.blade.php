@php
$fieldsByCategory = $fieldsByCategory ?? \App\Models\RiderCustomField::fieldsByCategoryForForm();
$useDynamicFields = is_array($fieldsByCategory) && count($fieldsByCategory) > 0;
@endphp

@if ($useDynamicFields)
<div class="rider-info-section rider-form-layout">
{{-- One card per category — same chrome as rider information view --}}
@foreach($fieldsByCategory as $group)
@php
  $rfpGroupVisible = collect($group->fields)->contains(function ($item) {
    $fn = $item->kind === 'fixed' ? $item->field_key : ('cf_' . $item->field->id);
    return field_visible('rider', (string) $fn);
  });
  $orderedFields = collect($group->fields)->sortBy(function ($item) {
    $key = strtolower((string) (($item->kind ?? '') === 'fixed' ? ($item->field_key ?? '') : ''));
    $label = strtolower((string) (($item->kind ?? '') === 'fixed' ? ($item->label ?? '') : ($item->field->label ?? '')));
    $isReference = $key === 'rider_reference'
      || str_contains($key, 'rider_reference')
      || str_contains($label, 'reference of rider')
      || $label === 'reference rider'
      || $label === 'rider reference';
    return $isReference ? 1 : 0;
  })->values();
@endphp
@if($rfpGroupVisible)
<div class="col-12 rider-info-group" data-rfp-entity="rider">
  <div class="card mb-4">
    <div class="card-header">
      <div class="rider-htt min-w-0"><b>{{ $group->category->label }}</b></div>
    </div>
    <div class="card-body">
      <div class="rider-info-fields">
        @foreach($orderedFields as $item)
          @include('riders._form_field', ['item' => $item])
        @endforeach
      </div>
    </div>
  </div>
</div>
@endif
@endforeach
</div>
@else
<div class="alert alert-warning mb-0">
    No fields assigned in Rider Settings. Configure categories and fields under Settings Panel → Rider Settings.
</div>
@endif
