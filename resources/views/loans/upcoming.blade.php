@extends('loans.viewindex')

@section('toolbar_right')
<a href="{{ route('loans.upcomingInstallments', ['days' => 7]) }}" class="rl-btn ghost-nav {{ ($days ?? 30) == 7 ? 'on' : '' }}">7 days</a>
<a href="{{ route('loans.upcomingInstallments', ['days' => 30]) }}" class="rl-btn ghost-nav {{ ($days ?? 30) == 30 ? 'on' : '' }}">30 days</a>
<input class="rl-search" id="q" type="search" placeholder="Quick Search..." style="width:150px">
@endsection

@section('page_kpis')
@php
  $count = method_exists($data, 'total') ? $data->total() : $data->count();
  $totalEmi = $data->sum(fn ($i) => (float) ($i->remainingTotal() ?? $i->total_amount));
@endphp
<div class="lm-cards lm-cards--list">
  <div class="lm-card c-blue">
    <div class="l"><i class="ti ti-building-bank"></i> Installments Due</div>
    <div class="v">{{ $count }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-calendar"></i>Next {{ $days }} days</span>
    </div>
  </div>
  <div class="lm-card c-purple">
    <div class="l"><i class="ti ti-cash"></i> Total EMI Due</div>
    <div class="v">{{ \App\Helpers\Currency::format($totalEmi, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $count }} {{ \Illuminate\Support\Str::plural('installment', $count) }}</span>
    </div>
  </div>
  <div class="lm-card c-amber">
    <div class="l"><i class="ti ti-clock"></i> Pending</div>
    <div class="v">{{ $count }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-hourglass"></i>Awaiting payment</span>
    </div>
  </div>
  <div class="lm-card c-teal">
    <div class="l"><i class="ti ti-calendar"></i> Next Due Date</div>
    <div class="v">{{ optional($data->first())->due_date?->format('d M Y') ?: '—' }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-calendar-event"></i>Earliest due</span>
    </div>
  </div>
</div>
@endsection

@section('page_content')
<div class="rl-tbox" id="tbox">
  @include('loans.upcoming_table', ['data' => $data])
</div>
<div id="rlPagerWrap">
  @if(method_exists($data, 'links'))
  @include('components.riders-demo-pagination', ['paginator' => $data, 'entityLabel' => 'installments'])
  @endif
</div>
@endsection

@section('loan_page_script')
<script>
$('#q').on('input', function () {
  const q = this.value.toLowerCase();
  $('#tbox tbody tr').each(function () {
    $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
  });
});

$('#rlPagerWrap').on('click', 'a.rl-pg[data-page]', function (e) {
  e.preventDefault();
  const url = new URL(this.href, window.location.origin).href;
  if (window.loansContentNav && typeof window.loansContentNav.navigate === 'function') {
    window.loansContentNav.navigate(url, true);
  } else {
    window.location.href = url;
  }
});
$('#rlPagerWrap').on('change', '#rlPerPage', function () {
  const url = new URL(window.location.href);
  url.searchParams.set('per_page', this.value);
  url.searchParams.set('page', '1');
  const href = url.toString();
  if (window.loansContentNav && typeof window.loansContentNav.navigate === 'function') {
    window.loansContentNav.navigate(href, true);
  } else {
    window.location.href = href;
  }
});
</script>
@endsection
