@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', ($loan->loan_number ?? 'Bank Loan').' — '.($pageTitle ?? 'Overview'))

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/loan-module.css') }}?v={{ @filemtime(public_path('css/loan-module.css')) ?: '20260302-lpbh' }}">
@endpush

@section('content')
<div style="display: none;" class="loading-overlay" id="loading-overlay">
  <div class="spinner-border text-primary" role="status"></div>
</div>

<div class="module-list loan-module loan-prof pt-3">
  @include('flash::message')
  <div class="lp-grid">
    @include('loans.partials.loan_sidebar', ['loan' => $loan])
    <div class="lp-main">
      @include('loans.partials.loan_tabs', ['loan' => $loan, 'activeTab' => $activeTab ?? 'overview'])
      @yield('loan_content')
    </div>
  </div>

  @hasSection('loan_footer')
  <div class="lp-bar">
    @yield('loan_footer')
  </div>
  @endif
</div>
@endsection

@section('page-script')
<script src="{{ asset('js/loans-content-nav.js') }}?v=20260301d"></script>
<script>
(function () {
  const side = document.getElementById('loanSide');
  if (!side) return;
  const fav = document.getElementById('loanFavBtn');
  if (fav) {
    fav.addEventListener('click', function () {
      fetch(side.dataset.toggleFavorite, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': side.dataset.csrf,
          'Accept': 'application/json',
          'X-Requested-With': 'XMLHttpRequest'
        }
      }).then(r => r.json()).then(function (data) {
        if (!data.success) return;
        fav.classList.toggle('on', !!data.favorited);
        fav.textContent = data.favorited ? '★' : '☆';
      });
    });
  }
  const logoInput = document.getElementById('loanLogoInput');
  if (logoInput) {
    logoInput.addEventListener('change', function () {
      if (!this.files || !this.files[0]) return;
      const fd = new FormData();
      fd.append('logo', this.files[0]);
      fd.append('_token', side.dataset.csrf);
      $('#loading-overlay').show();
      fetch(this.dataset.upload, { method: 'POST', body: fd, headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
        .then(r => r.json())
        .then(function (data) {
          $('#loading-overlay').hide();
          if (data.url) location.reload();
          else Swal.fire({ icon: 'error', title: 'Upload failed', text: data.message || 'Could not upload logo.' });
        })
        .catch(function () {
          $('#loading-overlay').hide();
          Swal.fire({ icon: 'error', title: 'Upload failed' });
        });
    });
  }
})();
</script>
@yield('loan_page_script')
@endsection
