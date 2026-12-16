@extends('banks.view')

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/module-list.css') }}?v={{ @filemtime(public_path('css/module-list.css')) ?: time() }}">
<link rel="stylesheet" href="{{ asset('css/cheques-list.css') }}?v=20261128f">
@endpush

{{-- Thin shell: body + tab init live in banks.partials.content.cheques --}}
@section('page_content')
  @include('banks.partials.content.cheques')
@endsection
