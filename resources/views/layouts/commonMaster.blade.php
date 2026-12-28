<!DOCTYPE html>
@php
$menuFixed = ($configData['layout'] === 'vertical') ? ($menuFixed ?? '') : (($configData['layout'] === 'front') ? '' : $configData['headerType']);
$navbarType = ($configData['layout'] === 'vertical') ? ($configData['navbarType'] ?? '') : (($configData['layout'] === 'front') ? 'layout-navbar-fixed': '');
$isFront = ($isFront ?? '') == true ? 'Front' : '';
$contentLayout = (isset($container) ? (($container === 'container-xxl') ? "layout-compact" : "layout-wide") : "");
@endphp

<html lang="{{ session()->get('locale') ?? app()->getLocale() }}" class="{{ $configData['style'] }}-style {{($contentLayout ?? '')}} {{ ($navbarType ?? '') }} {{ ($menuFixed ?? '') }} {{ $menuCollapsed ?? '' }} {{ $footerFixed ?? '' }} {{ $customizerHidden ?? '' }}" dir="{{ $configData['textDirection'] }}" data-theme="{{ $configData['theme'] }}" data-assets-path="{{ asset('/assets') . '/' }}" data-base-url="{{url('/')}}" data-framework="laravel" data-template="{{ $configData['layout'] . '-menu-' . $configData['theme'] . '-' . $configData['style'] }}" data-app-currency-code="{{ $appCurrencyCode ?? \App\Helpers\Currency::code() }}" data-app-currency-symbol="{{ $appCurrencySymbol ?? \App\Helpers\Currency::symbol() }}">

<head>
  <meta charset="utf-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0, user-scalable=no, minimum-scale=1.0, maximum-scale=1.0" />

  <title>
    @yield('title') |
    {{ config('variables.templateName') ?: 'TemplateName' }}
    @if(config('variables.templateSuffix'))
      | {{ config('variables.templateSuffix') }}
    @endif
  </title>
  <meta name="description" content="{{ config('variables.templateDescription') ? config('variables.templateDescription') : '' }}" />
  <meta name="keywords" content="{{ config('variables.templateKeyword') ? config('variables.templateKeyword') : '' }}">
  <!-- laravel CRUD token -->
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <!-- Canonical SEO -->
  <link rel="canonical" href="{{ config('variables.productPage') ? config('variables.productPage') : '' }}">
  <!-- Favicon -->
  <link rel="icon" type="image/x-icon" href="{{ asset('assets/img/favicon/favicon.png') }}" />
  <link rel="apple-touch-icon" href="{{asset('assets/img/favicon/apple-touch.png')}}">



  <!-- Include Styles -->
  <!-- $isFront is used to append the front layout styles only on the front layout otherwise the variable will be blank -->
  @include('layouts/sections/styles' . $isFront)

  <!-- Include Scripts for customizer, helper, analytics, config -->
  <!-- $isFront is used to append the front layout scriptsIncludes only on the front layout otherwise the variable will be blank -->
  @include('layouts/sections/scriptsIncludes' . $isFront)

  @vite('resources/sass/app.scss')
  @vite('resources/js/app.js')
  {{-- Company font/date prefs must load after vendor + Vite CSS --}}
  @include('layouts.partials.company_global_preferences')
  {{-- Rider module look for every ERP module; loaded last so it wins over page/brand CSS --}}
  <link rel="stylesheet" href="{{ asset('css/erp-rider-theme.css') }}?v={{ @filemtime(public_path('css/erp-rider-theme.css')) ?: time() }}" />
</head>

<body>

  <input type="hidden" name="base_url" id="base_url" value="{{ url("/")}}" />
  <!-- Layout Content -->
  @yield('layoutContent')
  <!--/ Layout Content -->

  @include('_partials.modal')
  @include('_partials.offcanvas')
  @include('_partials.voucher_panel')
  @include('vouchers.partials.doc_viewer')
  @include('partials.document_scan_script')
  <!-- Include Scripts -->
  <!-- $isFront is used to append the front layout scripts only on the front layout otherwise the variable will be blank -->
  @include('layouts/sections/scripts' . $isFront)

  {{-- Global name hover card tip (photo → ID → name) --}}
  <div class="emp-hv" id="entityHv" role="tooltip" aria-hidden="true"></div>

  {{-- After page styles: clear white shells under wave banners and tables --}}
  <link rel="stylesheet" href="{{ asset('css/erp-canvas-clear.css') }}?v={{ @filemtime(public_path('css/erp-canvas-clear.css')) ?: time() }}" />

</body>

</html>