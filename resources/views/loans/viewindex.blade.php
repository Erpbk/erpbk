@extends('layouts.app')
@section('title', 'Bank Loans')

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}">
<link rel="stylesheet" href="{{ asset('css/loan-module.css') }}?v=20260301-navload1">
@endpush

@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
    <div class="spinner-border text-primary" role="status"></div>
</div>

<div class="module-list loan-module" id="loansListModule"
     data-toggle-favorite="{{ preg_replace('#/0$#', '', route('loans.toggleFavorite', ['id' => 0])) }}"
     data-csrf="{{ csrf_token() }}">
  <div class="rl-wrap">
    @include('flash::message')

    @hasSection('page_kpis')
      @yield('page_kpis')
    @endif

    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <div class="rl-dd">
          <button type="button" class="rl-btn" id="actBtn" aria-haspopup="true" aria-expanded="false">
            <i class="ti ti-plus"></i>
            Action
            <i class="ti ti-chevron-down"></i>
          </button>
          <div class="rl-menu" id="actMenu" hidden role="menu">
            @can('loans_create')
            <a role="menuitem" href="{{ route('loans.create') }}">
              <i class="ti ti-building-bank"></i>
              <span><strong>Add Bank Loan</strong><em>Bank account + installment plan</em></span>
            </a>
            @endcan
          </div>
        </div>
        @include('loans.partials.nav_tabs')
      </div>
      <div class="rl-tb-right">
        @yield('toolbar_right')
      </div>
    </div>

    @yield('page_content')
  </div>
</div>
@yield('loan_page_after')
{{-- Page scripts inside content so loans-content-nav can re-run them after swap --}}
@yield('loan_page_script')
@endsection

@section('page-script')
<script src="{{ asset('js/loans-content-nav.js') }}?v=20260301d"></script>
@endsection
