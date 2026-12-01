@extends('layouts.app')
@section('title', 'Bank Loans')

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v=20261201-loans">
<link rel="stylesheet" href="{{ asset('css/loan-module.css') }}?v=20261201-ledger">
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
@endsection

@section('page-script')
<script>
(function () {
  const root = document.getElementById('loansListModule');
  if (!root) return;
  const actBtn = document.getElementById('actBtn');
  const actMenu = document.getElementById('actMenu');
  if (actBtn && actMenu) {
    actBtn.addEventListener('click', function (e) {
      e.stopPropagation();
      const open = !actMenu.hidden;
      actMenu.hidden = open;
      actBtn.setAttribute('aria-expanded', open ? 'false' : 'true');
    });
    document.addEventListener('click', function () {
      actMenu.hidden = true;
      actBtn.setAttribute('aria-expanded', 'false');
    });
  }

  root.addEventListener('click', function (e) {
    const star = e.target.closest('.lm-star');
    if (!star) return;
    e.preventDefault();
    e.stopPropagation();
    const id = star.getAttribute('data-id');
    if (!id) return;
    fetch(root.dataset.toggleFavorite + '/' + id, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': root.dataset.csrf,
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest'
      }
    }).then(r => r.json()).then(function (data) {
      if (!data.success) return;
      star.classList.toggle('on', !!data.favorited);
      const tr = star.closest('tr');
      if (tr) tr.classList.toggle('lm-fav', !!data.favorited);
    }).catch(function () {});
  });
})();
</script>
@yield('loan_page_script')
@endsection
