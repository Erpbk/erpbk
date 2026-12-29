@php
  $fieldName = $fieldName ?? 'rider_id';
  $fieldId = $fieldId ?? $fieldName;
  $placeholder = $placeholder ?? 'Type rider ID or name…';
  $selectedId = request($fieldName);
  $selectedRider = filled($selectedId)
    ? \App\Models\Riders::query()->select('id', 'rider_id', 'name')->find($selectedId)
    : null;
@endphp
<select
  name="{{ $fieldName }}"
  id="{{ $fieldId }}"
  class="form-control form-select fuel-rider-search"
  data-placeholder="{{ $placeholder }}"
  data-search-riders="{{ route('fuel_data.summary.search_riders') }}"
>
  <option value=""></option>
  @if($selectedRider)
    <option value="{{ $selectedRider->id }}" selected>{{ trim(($selectedRider->rider_id ?? '') . '-' . ($selectedRider->name ?? ''), '-') }}</option>
  @endif
</select>
