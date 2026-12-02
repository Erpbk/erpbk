@php
  $bankFormLayout = \App\Support\BankFormLayout::formGroups();
  $isBankEdit = isset($banks) && !empty($banks->id);
  $groupIcon = static function (?string $title): string {
    $t = strtolower((string) $title);
    return match (true) {
      str_contains($t, 'basic') || str_contains($t, 'account') || str_contains($t, 'bank') => 'ti ti-building-bank',
      str_contains($t, 'contact') || str_contains($t, 'detail') => 'ti ti-id',
      str_contains($t, 'balance') || str_contains($t, 'amount') => 'ti ti-cash',
      str_contains($t, 'status') || str_contains($t, 'other') => 'ti ti-toggle-left',
      default => 'ti ti-forms',
    };
  };
@endphp

@if($bankFormLayout['useCategories'])
  @foreach($bankFormLayout['groups'] as $group)
    @php
      $fields = collect($group['fields'] ?? [])
        ->reject(fn ($field) => $isBankEdit && ($field['key'] ?? null) === 'balance')
        ->values()
        ->all();
      if ($fields === []) {
        continue;
      }
      $title = $group['title'] ?: __('Account Details');
      $ico = $groupIcon($title);
    @endphp
    <div class="card mb-3">
      <div class="card-header">
        <div class="d-flex align-items-center gap-3 min-w-0">
          <div class="rider-hic" aria-hidden="true"><i class="{{ $ico }}"></i></div>
          <div class="rider-htt min-w-0">
            <b>{{ $title }}</b>
            <span>{{ __('Bank account fields') }}</span>
          </div>
        </div>
      </div>
      <div class="card-body">
        <div class="lp-f">
          @foreach($fields as $field)
            @include('banks._field_input', ['fieldKey' => $field['key'], 'label' => $field['label']])
          @endforeach
        </div>
      </div>
    </div>
  @endforeach
@else
  @php
    $fields = collect($bankFormLayout['groups'][0]['fields'] ?? [])
      ->reject(fn ($field) => $isBankEdit && ($field['key'] ?? null) === 'balance')
      ->values()
      ->all();
  @endphp
  <div class="card mb-3">
    <div class="card-header">
      <div class="d-flex align-items-center gap-3 min-w-0">
        <div class="rider-hic" aria-hidden="true"><i class="ti ti-building-bank"></i></div>
        <div class="rider-htt min-w-0">
          <b>{{ __('Bank Information') }}</b>
          <span>{{ __('Account identity and banking details') }}</span>
        </div>
      </div>
    </div>
    <div class="card-body">
      <div class="lp-f">
        @foreach($fields as $field)
          @include('banks._field_input', ['fieldKey' => $field['key'], 'label' => $field['label']])
        @endforeach
      </div>
    </div>
  </div>
@endif
