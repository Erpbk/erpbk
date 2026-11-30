@php
  $isRiderEdit = ($files->type ?? null) === 'rider';
@endphp

{!! Form::model($files, [
  'route' => ['files.update', $files->id],
  'method' => 'patch',
  'id' => 'formajax',
  'enctype' => 'multipart/form-data',
  'class' => $isRiderEdit ? 'rider-doc-create-form' : '',
]) !!}

@if($isRiderEdit)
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
    {!! Form::submit('Update', ['class' => 'btn btn-primary']) !!}
  </div>
@endif

{!! Form::close() !!}
