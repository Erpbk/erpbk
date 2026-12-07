@extends('employees.view')
@section('title','Visa Expenses')
@section('page_content')
@include('visa_expenses._entries_body')
@endsection
@section('page-script')
@parent
@include('visa_expenses._entries_scripts')
@endsection
