{{-- Soft-nav fragment hook: future partials return this view alone. --}}
<div data-soft-nav-fragment="loans-upcoming">
  <div class="rl-tbox" id="tbox">
    @include('loans.upcoming_table', ['data' => $data])
  </div>
  <div id="rlPagerWrap">
    @if(method_exists($data, 'links'))
      @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'installments'])
    @endif
  </div>
</div>

<script>
(function () {
  if (!window.jQuery) return;
  var $ = window.jQuery;

  function bindUpcoming() {
    $('#q').off('input.loansSoftNav').on('input.loansSoftNav', function () {
      var q = this.value.toLowerCase();
      $('#tbox tbody tr').each(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
      });
    });

    $('#rlPagerWrap').off('click.loansSoftNav', 'a.rl-pg[data-page]').on('click.loansSoftNav', 'a.rl-pg[data-page]', function (e) {
      e.preventDefault();
      var url = new URL(this.href, window.location.origin).href;
      if (window.loansContentNav && typeof window.loansContentNav.navigate === 'function') {
        window.loansContentNav.navigate(url, true);
      } else {
        window.location.href = url;
      }
    });
    $('#rlPagerWrap').off('change.loansSoftNav', '#rlPerPage').on('change.loansSoftNav', '#rlPerPage', function () {
      var url = new URL(window.location.href);
      url.searchParams.set('per_page', this.value);
      url.searchParams.set('page', '1');
      var href = url.toString();
      if (window.loansContentNav && typeof window.loansContentNav.navigate === 'function') {
        window.loansContentNav.navigate(href, true);
      } else {
        window.location.href = href;
      }
    });
  }

  bindUpcoming();
  window.loansUpcomingReinit = bindUpcoming;
})();
</script>
