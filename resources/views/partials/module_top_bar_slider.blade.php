@php
// Only use an explicit top-bar module key (View::share / controller) or the current route.
// Do NOT fall back to ambient $moduleKey — Blade @foreach(... as $moduleKey) in @section
// content leaks into the layout and can show another module's top bar (e.g. Riders on Agreements).
$topBarModuleKey = $topBarModuleKey ?? (\App\Support\ModuleRouteResolver::fromRequest() ?? '');
$topBarConfig = $topBarConfig ?? \App\Support\ErpModuleRegistry::topBarConfig($topBarModuleKey);
$topBarSliderCategories = $topBarSliderCategories ?? collect();
$topBarOptionStats = $topBarOptionStats ?? [];

if ($topBarModuleKey && $topBarSliderCategories->isEmpty()) {
$listingData = app(\App\Services\Module\TopBarListingService::class)->listingViewData($topBarModuleKey, request());
$topBarSliderCategories = $listingData['topBarSliderCategories'] ?? collect();
$topBarOptionStats = $listingData['topBarOptionStats'] ?? [];
$topBarConfig = $listingData['topBarConfig'] ?? $topBarConfig;
}

$topBarStatDefinitions = $topBarStatDefinitions ?? app(\App\Services\Module\TopBarListingService::class)->statDefinitions($topBarModuleKey);
$topBarOptionLabels = $topBarConfig['option_labels'] ?? [];
$hasTopBarCards = $topBarSliderCategories->sum(fn ($c) => $c->options->count()) > 0;
$inactiveStatKeys = ['inactive', 'pending', 'off_road', 'unpaid', 'returned', 'expired'];
$cardIcoActive = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="M8 12.5l2.4 2.4L16.2 9"/></svg>';
$cardIcoInactive = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="12" r="9"/><path d="M9 9l6 6M15 9l-6 6"/></svg>';
@endphp

@if($topBarConfig && $hasTopBarCards)
@php
$sliderId = 'erpTopBarSlider_' . preg_replace('/[^a-z0-9_]/', '_', $topBarModuleKey);
$trackId = $sliderId . '_track';
$optionIdParam = (string) ($topBarConfig['request']['option_id'] ?? 'top_option_id');
$statusParam = (string) ($topBarConfig['request']['status'] ?? '');
$selectedOptionId = (int) request($optionIdParam, 0);
$selectedStatuses = $statusParam !== '' ? request($statusParam, []) : [];
if (!is_array($selectedStatuses)) {
$selectedStatuses = $selectedStatuses !== '' && $selectedStatuses !== null ? [(string) $selectedStatuses] : [];
}
$statCount = count($topBarStatDefinitions);
@endphp

<div class="erp-layout-ticker mb-2" id="{{ $sliderId }}">
  <div class="rl-ticker" id="{{ $sliderId }}_ticker" aria-label="Summary cards">
    <div class="rl-track erp-top-bar-track" id="{{ $trackId }}">
      @foreach($topBarSliderCategories as $category)
      @foreach($category->options as $option)
      @php
      $optionStats = $topBarOptionStats[$option->id] ?? [];
      $isCardActive = $selectedOptionId === (int) $option->id;
      $categoryColumn = trim((string) ($category->db_column ?? $category->rider_column ?? $category->bike_column ?? $category->employee_column ?? $category->cheque_column ?? ''));
      $sourceTable = (string) ($topBarConfig['source_table'] ?? '');
      $optionName = (string) $option->name;
      $optionTitle = $topBarOptionLabels[$optionName] ?? $optionName;
      $numericStatusColumn = $sourceTable !== ''
      ? \App\Support\TopBarNumericStatus::resolveNumericStatusColumn($sourceTable)
      : null;
      if ($numericStatusColumn !== null && $categoryColumn === $numericStatusColumn) {
      $optionTitle = \App\Support\TopBarNumericStatus::labelForValue($optionName);
      } elseif (
      !array_key_exists($optionName, $topBarOptionLabels)
      && in_array($topBarModuleKey, ['bike_list', 'bikes'], true)
      && $categoryColumn !== ''
      ) {
      $optionTitle = \App\Models\BikeCustomField::displayLabelForFixedFieldValue($categoryColumn, $optionName);
      }
      @endphp
      <div
        class="rl-card{{ $isCardActive ? ' sel' : '' }}{{ $statCount > 2 ? ' is-wide' : '' }}"
        data-option-id="{{ $option->id }}"
        title="{{ $optionTitle }}"
        role="button">
        <div class="rl-card-hd">
          <h4>{{ $optionTitle }}</h4>
          <small>{{ $category->name }}</small>
        </div>
        <div class="rl-boxes{{ $statCount < 2 ? ' is-single' : '' }}">
          @foreach($topBarStatDefinitions as $statKey => $statMeta)
          @php
          $statLabel = is_array($statMeta) ? ($statMeta['label'] ?? ucfirst($statKey)) : ucfirst($statKey);
          $statValue = (int) ($optionStats[$statKey] ?? 0);
          $isStatSelected = $isCardActive && in_array($statKey, $selectedStatuses, true);
          if ($statKey === 'inactive' && $topBarModuleKey === 'employees') {
          $isStatSelected = $isCardActive && (
          in_array('inactive', $selectedStatuses, true)
          || in_array('on_leave', $selectedStatuses, true)
          );
          }
          $statTone = in_array($statKey, $inactiveStatKeys, true) ? 'i' : 'a';
          @endphp
          <div
            class="rl-box {{ $statTone }}{{ $isStatSelected ? ' is-on' : '' }}"
            data-stat-key="{{ $statKey }}">
            {!! $statTone === 'i' ? $cardIcoInactive : $cardIcoActive !!}
            <span>{{ strtoupper($statLabel) }}</span>
            <b>{{ $statValue }}</b>
          </div>
          @endforeach
        </div>
      </div>
      @endforeach
      @endforeach
    </div>
  </div>
</div>

@include('partials.module_top_bar_slider_script', [
'topBarModuleKey' => $topBarModuleKey,
'topBarConfig' => $topBarConfig,
'trackId' => $trackId,
'sliderId' => $sliderId,
])
@endif
