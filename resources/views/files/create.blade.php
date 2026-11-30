@php
  $isRiderCreate = request('type') === 'rider';
@endphp

{!! Form::open([
  'route' => 'files.store',
  'id' => 'formajax',
  'enctype' => 'multipart/form-data',
  'class' => $isRiderCreate ? 'rider-doc-create-form' : '',
]) !!}

@if($isRiderCreate)
  <div class="rider-doc-create-grid">
    @include('files.fields')
  </div>
  <div class="rider-fm-f rider-doc-create-actions">
    <button type="button" class="rider-fm-c" data-bs-dismiss="modal">Cancel</button>
    <button type="submit" class="rider-fm-s">Save</button>
  </div>
@else
  <div class="row">
    @include('files.fields')
  </div>
  <div class="action-btn pt-3">
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
  </div>
@endif

{!! Form::close() !!}
