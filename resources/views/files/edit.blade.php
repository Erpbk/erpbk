@php
  $entityType = trim((string) ($files->type ?? request('type', '')));
  $useDocCreateUi = in_array($entityType, ['rider', 'bank', 'supplier', 'garage'], true);
  $isGeneralDocumentsForm = $entityType === '';
  $useBikeDocUi = $entityType === 'bike';
@endphp

{!! Form::model($files, [
  'route' => ['files.update', $files->id],
  'method' => 'patch',
  'id' => 'formajax',
  'enctype' => 'multipart/form-data',
  'class' => $useDocCreateUi
    ? 'rider-doc-create-form'
    : (($isGeneralDocumentsForm || $useBikeDocUi) ? 'rider-doc-upload-form' : ''),
]) !!}

@if($useDocCreateUi)
  <div class="rider-doc-create-grid">
    @include('files.fields')
  </div>
  <div class="rider-fm-f rider-doc-create-actions">
    <button type="submit" class="rider-btn">
      <i class="ti ti-device-floppy"></i>Save
    </button>
  </div>
@elseif($isGeneralDocumentsForm || $useBikeDocUi)
  @include('files.fields')
@else
  <div class="row">
    @include('files.fields')
  </div>
  <div class="action-btn pt-3">
    {!! Form::submit('Update', ['class' => 'btn btn-primary']) !!}
  </div>
@endif

{!! Form::close() !!}
