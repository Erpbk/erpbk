@extends('loans.viewindex')

@section('toolbar_right')
<form method="GET" class="d-flex align-items-center gap-2 flex-nowrap">
  <input type="date" name="from_date" value="{{ $from }}" class="rl-search" style="width:auto;box-shadow:none">
  <span style="color:#64748b;font-weight:600">to</span>
  <input type="date" name="to_date" value="{{ $to }}" class="rl-search" style="width:auto;box-shadow:none">
  <button type="submit" class="rl-btn"><i class="ti ti-check"></i> Apply</button>
</form>
@endsection

@section('page_kpis')
@php
  $flat = $rows->flatten(1);
  $totInterest = $flat->sum('interest_amount');
  $instCount = $flat->count();
  $loanCount = $flat->pluck('loan_id')->unique()->count();
@endphp
<div class="lm-cards lm-cards--list">
  <div class="lm-card c-green">
    <div class="l"><i class="ti ti-check"></i> Total Interest Paid</div>
    <div class="v">{{ \App\Helpers\Currency::format($totInterest, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-calendar"></i>{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</span>
    </div>
  </div>
  <div class="lm-card c-blue">
    <div class="l"><i class="ti ti-building-bank"></i> Installments Paid</div>
    <div class="v">{{ $instCount }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-list-numbers"></i>{{ $instCount }} {{ \Illuminate\Support\Str::plural('installment', $instCount) }}</span>
    </div>
  </div>
  <div class="lm-card c-teal">
    <div class="l"><i class="ti ti-percentage"></i> Avg. Interest / Installment</div>
    <div class="v">{{ \App\Helpers\Currency::format($instCount ? $totInterest / $instCount : 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-calculator"></i>Per installment</span>
    </div>
  </div>
  <div class="lm-card c-green">
    <div class="l"><i class="ti ti-check"></i> Loans</div>
    <div class="v">{{ $loanCount }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $loanCount }} {{ \Illuminate\Support\Str::plural('loan', $loanCount) }}</span>
    </div>
  </div>
</div>
@endsection

@section('page_content')
  @include('loans.partials.content.interest_summary')
@endsection
