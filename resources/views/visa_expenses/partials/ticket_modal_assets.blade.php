{{--
  Blue ticket modal styles for #modalTop.visa-expense-modal.
  Emit a direct <link> (not @push): entries markup is yielded in <body> after
  @stack('third_party_stylesheets') in <head>, so a late @push never appears.
--}}
@once
<link rel="stylesheet" href="{{ asset('css/rider-profile-demo.css') }}?v=20260301-visa-modal-always">
@endonce
