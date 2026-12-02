@php
  $filterChips = $filterChips ?? [];
  $keep = request()->except(['page']);
@endphp

@if(count($filterChips))
@foreach($filterChips as $chip)
  @php
    $params = $keep;
    unset($params[$chip['key']]);
    $href = request()->url() . (count($params) ? '?' . http_build_query($params) : '');
  @endphp
  <span class="rl-chip">
    <span>{{ $chip['label'] }}: {{ $chip['value'] }}</span>
    <a href="{{ $href }}" aria-label="Remove {{ $chip['label'] }} filter">×</a>
  </span>
@endforeach
@endif
