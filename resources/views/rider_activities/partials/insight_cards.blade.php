@php
  $insightCards = collect($insightCards ?? [])
    ->reject(fn ($card) => ! empty($card['hidden_in_demo']))
    ->values()
    ->all();
  $demoMode = $demoMode ?? 'activities';
  $baseParams = request()->except(['insight_card', 'page']);
  $projects = $projects ?? collect();

  $bannerTitle = match ($demoMode) {
    'live' => 'Live Activities',
    'summary' => 'Rider Summary',
    default => 'Rider Activities',
  };
  $bannerIcon = match ($demoMode) {
    'live' => 'ti ti-broadcast',
    'summary' => 'ti ti-clipboard-list',
    default => 'ti ti-activity',
  };

  $selectedProjectName = null;
  if (request()->filled('customer_id')) {
    $selectedProjectName = optional($projects->firstWhere('id', (int) request('customer_id')))->name;
  }
  $bannerSub = $selectedProjectName
    ? (string) $selectedProjectName
    : 'All Projects';

  $shortLabels = [
    'total' => 'Active Riders',
    'abs' => 'Absent',
    'off2' => 'Off 2-3 Days',
    'off4' => 'Off 4-5 Days',
    'off6' => 'Off 6+ Days',
    'low_hours' => 'Under 10 Hours',
    'low_orders' => 'Under 15 Orders',
    'pres' => 'Present',
    'labs' => 'Absent',
    'not_worked' => 'Not Worked',
    'high_rejections' => 'High Rejections',
    'perfect' => 'Perfect Riders',
  ];
  $statClass = [
    'total' => 'is-info',
    'abs' => 'is-danger',
    'off2' => 'is-warning',
    'off4' => 'is-warning',
    'off6' => 'is-danger',
    'low_hours' => 'is-warning',
    'low_orders' => 'is-warning',
    'pres' => 'is-success',
    'labs' => 'is-danger',
    'perfect' => 'is-success',
    'high_rejections' => 'is-danger',
  ];
@endphp

@if(count($insightCards))
{{-- Same nb-wave-banner + glass stats pattern as rider report --}}
<div class="nb-wave-banner" id="raInsightBanner" aria-label="{{ $bannerTitle }} stats">
  <div class="nb-wave-banner__brand">
    <div class="nb-wave-banner__ico" aria-hidden="true"><i class="{{ $bannerIcon }}"></i></div>
    <div>
      <h2 class="nb-wave-banner__title">{{ $bannerTitle }}</h2>
      <p class="nb-wave-banner__sub" id="raInsightProjectLabel">{{ $bannerSub }}</p>
    </div>
  </div>
  <div class="nb-wave-banner__stats">
    @foreach($insightCards as $card)
      @php
        $key = $card['key'] ?? '';
        $active = !empty($card['active']);
        $suffix = $card['suffix'] ?? '';
        $rawCount = $card['count'] ?? 0;
        $isDecimal = is_numeric($rawCount) && str_contains((string) $rawCount, '.');
        $countLabel = is_numeric($rawCount)
          ? \App\Helpers\Number::format($rawCount, $isDecimal ? null : 0)
          : $rawCount;
        $label = $shortLabels[$key] ?? ($card['title'] ?? 'Metric');
        $class = $statClass[$key] ?? '';

        $staticKeys = ['valid_days', 'total_orders', 'avg_ontime', 'total_rejected', 'total_hours'];
        if ($key !== '' && ! in_array($key, $staticKeys, true)) {
          $params = $baseParams;
          if ($active || $key === 'total') {
            unset($params['insight_card']);
          } else {
            $params['insight_card'] = $key;
          }
          $href = request()->url() . (count($params) ? '?' . http_build_query($params) : '');
        } else {
          $href = null;
        }
      @endphp
      @if($href)
        <a class="nb-wave-banner__stat {{ $class }}{{ $active ? ' is-on' : '' }}" href="{{ $href }}" data-ins="{{ $key }}" title="{{ $card['title'] ?? $label }}">
          <div class="nb-wave-banner__stat-value">{{ $countLabel }}{{ $suffix }}</div>
          <div class="nb-wave-banner__stat-label">{{ $label }}</div>
        </a>
      @else
        <div class="nb-wave-banner__stat {{ $class }}" data-ins="{{ $key }}" title="{{ $card['title'] ?? $label }}">
          <div class="nb-wave-banner__stat-value">{{ $countLabel }}{{ $suffix }}</div>
          <div class="nb-wave-banner__stat-label">{{ $label }}</div>
        </div>
      @endif
    @endforeach
  </div>
</div>
@endif
