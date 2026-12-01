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
@php
  $allRows = $rows->flatten(1);
@endphp
<div class="rl-tbox" id="tbox">
  <table class="table" id="dataTableBuilder">
    <thead>
      <tr id="rlHead">
        <th class="sorting" data-k="bank" tabindex="0">Bank<span class="ar">⇅</span></th>
        <th class="sorting" data-k="loan" tabindex="0">Loan<span class="ar">⇅</span></th>
        <th class="sorting" data-k="installment" tabindex="0">Installment<span class="ar">⇅</span></th>
        <th class="sorting" data-k="paid_date" tabindex="0">Paid Date<span class="ar">⇅</span></th>
        <th class="sorting" data-k="billing_month" tabindex="0">Billing Month<span class="ar">⇅</span></th>
        <th class="sorting" data-k="interest" tabindex="0">Interest<span class="ar">⇅</span></th>
      </tr>
    </thead>
    <tbody id="rlBody">
      @forelse($allRows as $inst)
      <tr class="text-center">
        <td class="name text-start">{{ $inst->loan?->bank_name ?: 'Unknown' }}</td>
        <td><a href="{{ route('loans.show', $inst->loan_id) }}">{{ $inst->loan?->loan_number }}</a></td>
        <td><span class="lm-badge muted">#{{ $inst->installment_no }}</span></td>
        <td>{{ $inst->paid_date?->format('d M Y') }}</td>
        <td>{{ $inst->paid_date?->format('M-Y') }}</td>
        <td>{{ number_format((float) $inst->interest_amount, 2) }}</td>
      </tr>
      @empty
      <tr>
        <td colspan="6" class="rl-empty text-center">No interest payments in this period.</td>
      </tr>
      @endforelse
      @if($allRows->isNotEmpty())
      <tr class="text-center lm-subtotal">
        <td colspan="5" class="text-end"><strong>Total</strong></td>
        <td><strong>{{ number_format((float) $totInterest, 2) }}</strong></td>
      </tr>
      @endif
    </tbody>
  </table>
</div>
@endsection
