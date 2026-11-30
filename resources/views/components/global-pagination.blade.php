@props([
    'paginator' => null,
    'perPageOptions' => [20, 50, 100, 'all'],
    'defaultPerPage' => 50,
    'theme' => 'demo',
    'itemLabel' => 'entries',
])

@php
/** Supports <x-global-pagination :paginator="..."/> and Paginator::->links() */
if (!$paginator) {
    return;
}

$currentPerPage = request()->input('per_page', $defaultPerPage);
$total = (int) $paginator->total();
$perPage = (int) $paginator->perPage();
$current = (int) $paginator->currentPage();
$last = max(1, (int) $paginator->lastPage());
$from = $total === 0 ? 0 : (int) ($paginator->firstItem() ?? 0);
$to = $total === 0 ? 0 : (int) ($paginator->lastItem() ?? 0);

if ($currentPerPage === 'all' || $currentPerPage === -1 || $currentPerPage === '-1') {
    $displayPerPage = 'all';
} else {
    $currentPerPage = is_numeric($currentPerPage) ? (int) $currentPerPage : $defaultPerPage;
    $currentPerPage = $currentPerPage > 0 ? $currentPerPage : $defaultPerPage;
    $displayPerPage = ($currentPerPage >= $total && $total > 0) ? 'all' : $currentPerPage;
}

$showingLabel = $total > 0
    ? 'Showing ' . $from . '-' . $to . ' of ' . number_format($total) . ' ' . $itemLabel
    : '0 ' . $itemLabel;

$nums = [];
for ($p = 1; $p <= $last; $p++) {
    if ($p === 1 || $p === $last || abs($p - $current) <= 1) {
        $nums[] = $p;
    } elseif (end($nums) !== '…') {
        $nums[] = '…';
    }
}

$appended = $paginator->appends(request()->query());
$perPageSelectId = 'perPageSelect_' . uniqid();
@endphp

@if ($paginator->hasPages() || $total > 0)
<div class="rl-pager global-pagination-container" id="{{ $perPageSelectId }}_wrap">
  <div class="d-flex align-items-center gap-2 flex-wrap rl-pager-left">
    <span class="info rl-pager-info">{{ $showingLabel }}</span>
    <select class="rl-per-page gp-per-page" id="{{ $perPageSelectId }}" aria-label="Rows per page">
      @foreach($perPageOptions as $option)
        @if($option === 'all' || $option === -1 || $option === '-1')
          <option value="{{ $option }}" @selected($displayPerPage === 'all' || $currentPerPage == -1 || $currentPerPage == '-1')>All</option>
        @else
          <option value="{{ $option }}" @selected((string) $displayPerPage === (string) $option)>{{ $option }}</option>
        @endif
      @endforeach
    </select>
  </div>

  @if($paginator->hasPages())
  <div class="rl-pages">
    @if($current <= 1)
      <span class="rl-pg disabled">‹ Previous</span>
    @else
      <a class="rl-pg" href="{{ $appended->previousPageUrl() }}">‹ Previous</a>
    @endif

    @foreach($nums as $n)
      @if($n === '…')
        <span class="rl-pg disabled">…</span>
      @elseif($n === $current)
        <span class="rl-pg cur" aria-current="page">{{ $n }}</span>
      @else
        <a class="rl-pg" href="{{ $appended->url($n) }}">{{ $n }}</a>
      @endif
    @endforeach

    @if($current >= $last)
      <span class="rl-pg disabled">Next ›</span>
    @else
      <a class="rl-pg" href="{{ $appended->nextPageUrl() }}">Next ›</a>
    @endif
  </div>
  @endif
</div>

<script>
(function () {
  var select = document.getElementById(@json($perPageSelectId));
  if (!select || select.dataset.gpBound === '1') return;
  select.dataset.gpBound = '1';
  select.addEventListener('change', function () {
    var url = new URL(window.location.href);
    url.searchParams.set('per_page', this.value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
  });
})();
</script>
@endif
