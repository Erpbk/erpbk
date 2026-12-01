@extends('loans.viewindex')

@section('toolbar_right')
<form method="GET" class="d-flex align-items-center gap-2 flex-nowrap">
  <input type="date" name="from_date" value="{{ $from }}" class="rl-search" style="width:auto;box-shadow:none">
  <span style="color:#64748b;font-weight:600">to</span>
  <input type="date" name="to_date" value="{{ $to }}" class="rl-search" style="width:auto;box-shadow:none">
  <button type="submit" class="rl-btn"><i class="ti ti-check"></i> Apply</button>
</form>
@endsection

@section('page_content')
@php
  $flat = $rows->flatten(1);
  $totInterest = $flat->sum('interest_amount');
  $instCount = $flat->count();
  $loanCount = $flat->pluck('loan_id')->unique()->count();
@endphp
<div class="lm-cards">
  <div class="lm-card c-green">
    <div class="l"><i class="ti ti-check"></i> Total Interest Paid</div>
    <div class="v">{{ \App\Helpers\Currency::format($totInterest, 2) }}</div>
    <div class="s">{{ \Carbon\Carbon::parse($from)->format('d M Y') }} – {{ \Carbon\Carbon::parse($to)->format('d M Y') }}</div>
  </div>
  <div class="lm-card c-blue">
    <div class="l"><i class="ti ti-building-bank"></i> Installments Paid</div>
    <div class="v">{{ $instCount }}</div>
  </div>
  <div class="lm-card c-teal">
    <div class="l"><i class="ti ti-percentage"></i> Avg. Interest / Installment</div>
    <div class="v">{{ \App\Helpers\Currency::format($instCount ? $totInterest / $instCount : 0, 2) }}</div>
  </div>
  <div class="lm-card c-green">
    <div class="l"><i class="ti ti-check"></i> Loans</div>
    <div class="v">{{ $loanCount }}</div>
  </div>
</div>

@forelse($rows as $bankName => $installments)
<div class="lm-box mb-3">
  <div class="lm-boxhead">
    <div class="t" style="color:#2563eb;font-weight:700"><i class="ti ti-building-bank me-1"></i>{{ $bankName }}</div>
  </div>
  <table class="lm-tbl">
    <thead>
      <tr>
        <th>Loan</th>
        <th>Installment</th>
        <th>Paid Date</th>
        <th>Billing Month</th>
        <th>Interest</th>
      </tr>
    </thead>
    <tbody>
      @foreach($installments as $inst)
      <tr>
        <td>{{ $inst->loan?->loan_number }}</td>
        <td><span class="lm-badge muted">#{{ $inst->installment_no }}</span></td>
        <td>{{ $inst->paid_date?->format('d M Y') }}</td>
        <td>{{ $inst->paid_date?->format('M-Y') }}</td>
        <td>{{ number_format($inst->interest_amount, 2) }}</td>
      </tr>
      @endforeach
    </tbody>
    <tfoot>
      <tr>
        <td colspan="4" style="text-align:right;font-weight:700;background:#eef4ff;color:#1e3a8a">Subtotal</td>
        <td style="font-weight:700;background:#eef4ff;color:#1e3a8a">{{ number_format($installments->sum('interest_amount'), 2) }}</td>
      </tr>
    </tfoot>
  </table>
</div>
@empty
<div class="lm-box p-4 text-muted text-center">No interest payments in this period.</div>
@endforelse
@endsection
