@php
  $projectTicker = $projectTicker ?? [];
  $cardIco = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4"><circle cx="12" cy="8" r="4"/><path d="M4 21c0-4 4-6 8-6s8 2 8 6"/></svg>';
  $projectBaseParams = request()->except(['customer_id', 'page']);
  $supervisorBaseParams = request()->except(['fleet_supervisor', 'page']);
@endphp

@if(count($projectTicker))
<div class="rl-ticker" id="rlTicker" aria-label="Project and supervisor cards">
  <div class="rl-track" id="rlTrack">
    @for($loopPass = 0; $loopPass < 2; $loopPass++)
      @foreach($projectTicker as $p)
        @php
          $selected = !empty($p['selected']);
          $type = $p['type'] ?? 'project';
          if ($type === 'supervisor') {
            $params = $supervisorBaseParams;
            if ($selected) {
              unset($params['fleet_supervisor']);
            } else {
              $params['fleet_supervisor'] = $p['id'];
            }
          } else {
            $params = $projectBaseParams;
            if ($selected) {
              unset($params['customer_id']);
            } else {
              $params['customer_id'] = $p['id'];
            }
          }
          $href = request()->url() . (count($params) ? '?' . http_build_query($params) : '');
        @endphp
        <a href="{{ $href }}"
           class="rl-card{{ $selected ? ' sel' : '' }}"
           data-card-type="{{ $type }}"
           data-card-id="{{ $p['id'] }}"
           title="{{ $p['name'] }}"
           @if($loopPass === 1) aria-hidden="true" tabindex="-1" @endif>
          <div class="rl-card-hd">
            <h4>{{ $p['name'] }}</h4>
            <small>{{ $p['category'] ?? ($type === 'supervisor' ? 'Fleet Supervisor' : 'Project') }}</small>
          </div>
          <div class="rl-boxes">
            <div class="rl-box a">{!! $cardIco !!}<span>ACTIVE</span><b>{{ (int) ($p['active'] ?? $p['present'] ?? 0) }}</b></div>
            <div class="rl-box i">{!! $cardIco !!}<span>INACTIVE</span><b>{{ (int) ($p['inactive'] ?? $p['absent'] ?? 0) }}</b></div>
          </div>
        </a>
      @endforeach
    @endfor
  </div>
</div>
@endif
