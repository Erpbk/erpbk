{!! Form::model($garages, ['route' => ['garages.update', $garages->id], 'method' => 'patch', 'id' => 'formajax', 'class' => 'garage-form rider-doc-upload-form']) !!}

<div class="rider-doc-upload rider-dz-ui">
  @include('garages.fields')
</div>

<div class="rider-dz-footer">
  <button type="button" class="rider-btn rider-btn-muted" data-bs-dismiss="modal">Cancel</button>
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>Save Garage
  </button>
</div>

{!! Form::close() !!}

@include('files.partials.documents_upload_modal_styles')
<style>
  .garage-form .rider-dz-details-body textarea.form-control {
    height: auto;
    min-height: 88px;
    padding-top: 10px;
    padding-bottom: 10px;
  }
  .garage-form .rider-dz-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 14px;
  }
  .garage-form .rider-btn-muted {
    background: #e2e8f0;
    color: #334155;
  }
</style>
