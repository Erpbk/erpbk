{{-- Notification badges for expired / expiring documents (float on top of tab) --}}
@if(($expiredCount ?? 0) > 0 || ($expiringCount ?? 0) > 0)
<span class="rider-tab-badges">
  @if(($expiredCount ?? 0) > 0)
  <span class="rider-doc-status-bubble expired-bubble"
    title="{{ $expiredCount }} expired document{{ $expiredCount === 1 ? '' : 's' }}">
    {{ $expiredCount }}
  </span>
  @endif

  @if(($expiringCount ?? 0) > 0)
  <span class="rider-doc-status-bubble expiring-bubble"
    title="{{ $expiringCount }} document{{ $expiringCount === 1 ? '' : 's' }} expiring within 30 days">
    {{ $expiringCount }}
  </span>
  @endif
</span>
@endif

@once
<style>
  .rider-doc-status-bubble {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 1.1rem;
    padding: 0.12rem 0.4rem;
    border-radius: 999px;
    font-size: 0.62rem;
    font-weight: 700;
    line-height: 1.15;
    margin: 0;
    white-space: nowrap;
    box-shadow: none;
    border: 0;
    box-sizing: border-box;
  }

  .expired-bubble {
    background: #EF4444;
    color: #fff;
  }

  .expiring-bubble {
    background: #F59E0B;
    color: #fff;
  }
</style>
@endonce