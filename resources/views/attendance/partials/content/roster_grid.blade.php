{{-- Soft-nav fragment: grid host + pager + boot JSON for current rider page. --}}
<div data-soft-nav-fragment="attendance-roster-grid" id="roSoftHost">
  <div class="ro-panel att-demo" id="roPanel" aria-live="polite"></div>
  @if(isset($ridersPaginator))
    <div class="ro-pager-wrap module-list" id="roPagerWrap">
      @include('components.riders-demo-pagination', [
        'paginator' => $ridersPaginator,
        'entityLabel' => 'riders',
      ])
    </div>
  @endif
  <script type="application/json" id="rosterBoot">
    @json($boot ?? [])
  </script>
</div>
