@extends('banks.view')

{{-- Thin shell: body + tab init live in banks.partials.content.payments --}}
@section('page_content')
  @include('banks.partials.content.payments')
@endsection

@section('page-script')
  {{-- Shared vendor only; tab init must stay in the content partial (soft-nav re-runs it). --}}
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
@endsection
