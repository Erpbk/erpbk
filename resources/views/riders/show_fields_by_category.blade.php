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
  @php
    $catLabel = strtolower((string) ($group->category->label ?? ''));
    $catIcon = match (true) {
      str_contains($catLabel, 'personal') => 'ti ti-user',
      str_contains($catLabel, 'visa') || str_contains($catLabel, 'passport') || str_contains($catLabel, 'register') => 'ti ti-id',
      str_contains($catLabel, 'job') || str_contains($catLabel, 'employ') => 'ti ti-briefcase',
      str_contains($catLabel, 'labor') || str_contains($catLabel, 'labour') => 'ti ti-id-badge-2',
      str_contains($catLabel, 'contact') || str_contains($catLabel, 'address') => 'ti ti-map-pin',
      str_contains($catLabel, 'bank') || str_contains($catLabel, 'salary') || str_contains($catLabel, 'finance') => 'ti ti-cash',
      str_contains($catLabel, 'bike') || str_contains($catLabel, 'vehicle') => 'ti ti-motorbike',
      default => 'ti ti-list-details',
    };
  @endphp
  <div class="col-12 rider-info-group" data-rfp-entity="rider">
  <div class="card mb-4">
    <div class="card-header">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <div class="rider-hic" aria-hidden="true"><i class="{{ $catIcon }}"></i></div>
        <div class="rider-htt"><b>{{ $group->category->label }}</b></div>
      </div>
    </div>
    <div class="card-body">
      <div class="rider-info-fields">
        @foreach($orderedFields as $item)
          @include('riders._show_field', ['item' => $item, 'rider' => $rider])
        @endforeach
      </div>
    </div>
  </div>
  </div>
  @endif
@endforeach
