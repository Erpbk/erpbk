@extends($layout ?? 'layouts.app', ['hideModuleTopBarSlider' => true])

@section('title', 'Create Agreement')

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
@endpush

@section('content')
@include('flash::message')
@php
  $companySlug = request()->route('company_slug');
  $backUrl = ($assignModule ?? '') !== ''
    ? route('module-agreements.index', ['company_slug' => $companySlug, 'module' => $assignModule])
    : route('agreements.index', ['company_slug' => $companySlug]);
@endphp

<div class="module-list docs-demo agreement-create-page">
  <div class="rl-wrap" style="max-width:720px;margin:0 auto;">
    <div class="rl-toolbar">
      <div class="rl-tb-left">
        <a class="rl-btn" href="{{ $backUrl }}">
          <i class="ti ti-arrow-left"></i> Back
        </a>
      </div>
    </div>
    <div class="nb-wave-stack">
      <div class="nb-wave-banner" aria-label="Create agreement">
        <div class="nb-wave-banner__brand">
          <div class="nb-wave-banner__ico" aria-hidden="true"><i class="ti ti-file-plus"></i></div>
          <div>
            <h2 class="nb-wave-banner__title">New Agreement</h2>
            <p class="nb-wave-banner__sub">Name, code, module assignment, and status</p>
          </div>
        </div>
      </div>
      <div class="docs-panel" style="padding:18px;">
        @include('settings.agreements.partials.create_form')
      </div>
    </div>
  </div>
</div>
@endsection
