{{-- Legacy links('pagination') → shared demo pager --}}
@include('components.global-pagination', [
  'paginator' => $paginator,
  'itemLabel' => $itemLabel ?? 'entries',
])
