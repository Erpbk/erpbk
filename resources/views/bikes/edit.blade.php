@extends('bikes.view')

@section('page_content')

{!! Form::model($bikes, ['route' => ['bikes.update', $bikes->id], 'method' => 'patch', 'id' => 'formajax', 'data-rfp-entity' => 'bike']) !!}
  <input type="hidden" name="updated_by" value="{{ Auth::user()->id }}">

  @include('bikes.fields')

  <div class="mt-3 text-end">
    <button class="btn btn-primary" type="submit">Save</button>
  </div>
{!! Form::close() !!}
@endsection