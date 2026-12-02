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
  @include('loans.partials.content.upcoming')
@endsection
