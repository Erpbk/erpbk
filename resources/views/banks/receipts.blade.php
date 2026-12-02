@extends('banks.view')

{{-- Thin shell: body + tab init live in banks.partials.content.receipts --}}
@section('page_content')
  @include('banks.partials.content.receipts')
@endsection
