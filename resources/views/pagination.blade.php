{{-- Legacy links('pagination') / @include('pagination') → rider-list demo pager --}}
@include('components.riders-demo-pagination', [
  'paginator' => $paginator ?? $data ?? null,
  'entityLabel' => $entityLabel ?? $itemLabel ?? 'entries',
  'perPageOptions' => $perPageOptions ?? [20, 50, 100, 'all'],
])
<script>
(function () {
  var select = document.getElementById('rlPerPage');
  if (!select || select.dataset.gpBound === '1') return;
  select.dataset.gpBound = '1';
  select.addEventListener('change', function () {
    if (typeof window.onRlPerPageChange === 'function') {
      window.onRlPerPageChange(this.value);
      return;
    }
    var url = new URL(window.location.href);
    url.searchParams.set('per_page', this.value);
    url.searchParams.delete('page');
    window.location.href = url.toString();
  });
})();
</script>
