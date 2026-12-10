@php
  $insightCards = collect($insightCards ?? [])
    ->reject(fn ($card) => ! empty($card['hidden_in_demo']))
    ->values()
    ->all();
  $demoMode = $demoMode ?? 'activities';
  $baseParams = request()->except(['insight_card', 'insight_ref_date', 'page']);
  $projects = $projects ?? collect();

  $bannerTitle = match ($demoMode) {
    'live' => 'Live Activities',
    'summary' => 'Rider Summary',
    default => 'Rider Summary',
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
  $activeRidersCard = collect($insightCards)->firstWhere('key', 'total');
  $activeRidersCount = is_numeric($activeRidersCard['count'] ?? null)
    ? (int) $activeRidersCard['count']
    : null;
  $activeRidersLabel = $activeRidersCount !== null
    ? \App\Helpers\Number::format($activeRidersCount, 0) . ' Active Riders'
    : null;
  $projectLabel = $selectedProjectName
    ? (string) $selectedProjectName
    : 'All Projects';
  $bannerSub = $activeRidersLabel
    ? ($projectLabel . ' · ' . $activeRidersLabel)
    : $projectLabel;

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
            unset($params['insight_card'], $params['insight_ref_date']);
          } else {
            $params['insight_card'] = $key;
            if (! empty($card['reference_date'])) {
              $params['insight_ref_date'] = $card['reference_date'];
            } else {
              unset($params['insight_ref_date']);
            }
          }
          $href = request()->url() . (count($params) ? '?' . http_build_query($params) : '');
        } else {
          $href = null;
        }
      @endphp
      @php
        $activeRidersMeta = ($activeRidersCount !== null)
          ? \App\Helpers\Number::format($activeRidersCount, 0) . ' Active'
          : null;
        $cardTitle = $card['title'] ?? $label;
        if ($activeRidersMeta && $key !== 'total') {
          $cardTitle .= ' · ' . $activeRidersMeta . ' Riders';
        }
      @endphp
      @if($href)
        <a class="nb-wave-banner__stat {{ $class }}{{ $active ? ' is-on' : '' }}" href="{{ $href }}" data-ins="{{ $key }}" title="{{ $cardTitle }}">
          <div class="nb-wave-banner__stat-value">{{ $countLabel }}{{ $suffix }}</div>
          <div class="nb-wave-banner__stat-label">{{ $label }}</div>
          @if($activeRidersMeta)
            <div class="nb-wave-banner__stat-active">{{ $activeRidersMeta }}</div>
          @endif
        </a>
      @else
        <div class="nb-wave-banner__stat {{ $class }}" data-ins="{{ $key }}" title="{{ $cardTitle }}">
          <div class="nb-wave-banner__stat-value">{{ $countLabel }}{{ $suffix }}</div>
          <div class="nb-wave-banner__stat-label">{{ $label }}</div>
          @if($activeRidersMeta)
            <div class="nb-wave-banner__stat-active">{{ $activeRidersMeta }}</div>
          @endif
        </div>
      @endif
    @endforeach
  </div>
</div>
@endif
