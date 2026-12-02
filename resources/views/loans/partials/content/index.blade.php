{{-- Soft-nav fragment hook: future partials return this view alone. --}}
{{-- List-filter AJAX uses SoftNavigation::isListFilterAjax — not this fragment. --}}
<div data-soft-nav-fragment="loans-index">
  <div class="rl-tbox" id="tbox">
    @include('loans.table', ['data' => $data, 'favoriteLoanIds' => $favoriteLoanIds ?? []])
  </div>
  <div id="rlPagerWrap">
    @if(method_exists($data, 'links'))
      @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'loans'])
    @endif
  </div>
</div>
