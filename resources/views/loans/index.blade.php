@extends('loans.viewindex')

@section('toolbar_right')
<button type="button" class="rl-btn icon" id="copyBtn" title="Copy table" aria-label="Copy table">
  <i class="ti ti-copy"></i>
</button>
<input class="rl-search" id="q" type="search" placeholder="Quick Search..." aria-label="Quick search" value="{{ request('quick_search') }}">
<button type="button" class="rl-btn openFilterSidebar" id="filterBtn">
  <i class="ti ti-search"></i> Filter
</button>
@endsection

@section('page_kpis')
@php
  $active = (int) ($summary['active_count'] ?? 0);
  $draft = (int) ($summary['draft_count'] ?? 0);
  $closed = (int) ($summary['closed_count'] ?? 0);
@endphp
<div class="lm-cards lm-cards--list">
  <div class="lm-card c-blue">
    <div class="l"><i class="ti ti-building-bank"></i> Active Loans</div>
    <div class="v">{{ $active }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-stack-2"></i>{{ ($active + $draft + $closed) }} {{ \Illuminate\Support\Str::plural('loan', $active + $draft + $closed) }} total</span>
    </div>
  </div>
  <div class="lm-card c-red">
    <div class="l"><i class="ti ti-scale"></i> Outstanding</div>
    <div class="v red">{{ \App\Helpers\Currency::format($summary['total_outstanding'] ?? 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $active }} {{ \Illuminate\Support\Str::plural('loan', $active) }}</span>
    </div>
  </div>
  <div class="lm-card c-green">
    <div class="l"><i class="ti ti-check"></i> Paid Principal</div>
    <div class="v">{{ \App\Helpers\Currency::format($summary['paid_principal'] ?? 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $active }} {{ \Illuminate\Support\Str::plural('loan', $active) }}</span>
    </div>
  </div>
  <div class="lm-card c-teal">
    <div class="l"><i class="ti ti-percentage"></i> Paid Interest</div>
    <div class="v">{{ \App\Helpers\Currency::format($summary['paid_interest'] ?? 0, 2) }}</div>
    <div class="lm-foot">
      <span class="lm-pill"><i class="ti ti-building-bank"></i>{{ $active }} {{ \Illuminate\Support\Str::plural('loan', $active) }}</span>
    </div>
  </div>
  <div class="lm-card c-amber">
    <div class="l"><i class="ti ti-list"></i> Status</div>
    <div class="sr" style="color:#15803d"><span>Active</span><b>{{ $active }}</b></div>
    <div class="sr" style="color:#d97706"><span>Draft</span><b>{{ $draft }}</b></div>
    <div class="sr" style="color:#475569"><span>Closed</span><b>{{ $closed }}</b></div>
  </div>
</div>
@endsection

@section('page_content')
  @include('loans.partials.content.index')
@endsection

@section('loan_page_after')
  @include('loans.partials.content.index_filter')
@endsection

@section('loan_page_script')
  {{-- Init in content partial path so soft-nav re-runs it after #bodyloader swap. --}}
  @include('loans.partials.content.index_scripts')
@endsection
