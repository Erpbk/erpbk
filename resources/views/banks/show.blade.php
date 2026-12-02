@extends('banks.view')

{{-- Thin shell: body lives in banks.partials.content.information for future soft-nav fragments. --}}
@section('page_content')
  @include('banks.partials.content.information')
@endsection
