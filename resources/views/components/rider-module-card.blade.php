@props([
    'icon' => 'ti ti-file',
    'title',
    'subtitle' => null,
    'stats' => [],
])

<div {{ $attributes->class(['card rider-mcard mb-0']) }}>
  <div class="rider-mhdr">
    <div class="rider-hic"><i class="{{ $icon }}"></i></div>
    <div class="rider-htt">
      <b>{{ $title }}</b>
      @if($subtitle)
        <span>{{ $subtitle }}</span>
      @endif
    </div>
    @if(!empty($stats))
      <div class="rider-stats">
        @foreach($stats as $stat)
          <span class="rider-stat" style="--c: {{ $stat['color'] ?? '#3B82F6' }}">
            <b>{{ $stat['value'] ?? '' }}</b>
            <em>{{ $stat['label'] ?? '' }}</em>
          </span>
        @endforeach
      </div>
    @endif
  </div>
  {{ $toolbar ?? '' }}
  <div class="rider-mbody">
    {{ $slot }}
  </div>
  {{ $footer ?? '' }}
</div>
