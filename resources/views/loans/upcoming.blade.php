@extends('loans.viewindex')

@section('toolbar_right')
<a href="{{ route('loans.upcomingInstallments', ['days' => 7]) }}" class="rl-btn ghost-nav {{ ($days ?? 30) == 7 ? 'on' : '' }}">7 days</a>
<a href="{{ route('loans.upcomingInstallments', ['days' => 30]) }}" class="rl-btn ghost-nav {{ ($days ?? 30) == 30 ? 'on' : '' }}">30 days</a>
<input class="rl-search" id="q" type="search" placeholder="Quick Search..." style="width:150px">
@endsection

@section('page_content')
@php
  $count = method_exists($data, 'total') ? $data->total() : $data->count();
  $totalEmi = $data->sum(fn ($i) => (float) ($i->remainingTotal() ?? $i->total_amount));
@endphp
<div class="lm-cards">
  <div class="lm-card c-blue">
    <div class="l"><i class="ti ti-building-bank"></i> Installments Due</div>
    <div class="v">{{ $count }}</div>
    <div class="s">Next {{ $days }} days</div>
  </div>
  <div class="lm-card c-purple">
    <div class="l"><i class="ti ti-cash"></i> Total EMI Due</div>
    <div class="v">{{ \App\Helpers\Currency::format($totalEmi, 2) }}</div>
  </div>
  <div class="lm-card c-amber">
    <div class="l"><i class="ti ti-clock"></i> Pending</div>
    <div class="v">{{ $count }}</div>
  </div>
  <div class="lm-card c-teal">
    <div class="l"><i class="ti ti-calendar"></i> Next Due Date</div>
    <div class="v">{{ optional($data->first())->due_date?->format('d M Y') ?: '—' }}</div>
  </div>
</div>

<div class="lm-box">
  <div class="lm-boxhead">
    <div class="t"><strong>Upcoming Installments</strong> <small class="text-muted">({{ $days }} days)</small></div>
  </div>
  @include('loans.upcoming_table', ['data' => $data])
</div>
@endsection

@section('loan_page_script')
<script>
$('#q').on('input', function () {
  const q = this.value.toLowerCase();
  $('.lm-box tbody tr').each(function () {
    $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
  });
});
</script>
@endsection
