@php
  $filterChips = $filterChips ?? [];
  $keep = request()->except(['page']);
@endphp

@if(count($filterChips))
@foreach($filterChips as $chip)
  @php
    $params = $keep;
    unset($params[$chip['key']]);
    // Clearing an insight card also drops its frozen reference date.
    if (($chip['key'] ?? '') === 'insight_card') {
      unset($params['insight_ref_date']);
    }
    $href = request()->url() . (count($params) ? '?' . http_build_query($params) : '');
  @endphp
  <span class="rl-chip">
    <span>{{ $chip['label'] }}: {{ $chip['value'] }}</span>
    <a href="{{ $href }}" aria-label="Remove {{ $chip['label'] }} filter">×</a>
  </span>
@endforeach
@endif
