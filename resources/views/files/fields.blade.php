@php
  $editing = isset($files) && $files;
  $entityType = $editing ? ($files->type ?? request('type')) : request('type');
  $entityTypeId = $editing ? ($files->type_id ?? request('type_id')) : request('type_id');
  $useDocCreateUi = in_array((string) $entityType, ['rider', 'bank'], true);
  $suggest = request('suggested_name') ?? false;
  $nameValue = old('suggested_name', $editing ? ($files->name ?? '') : ($suggest ?: ''));
  $expiryValue = old('expiry_date', $editing && $files->expiry_date
    ? \Illuminate\Support\Carbon::parse($files->expiry_date)->format('Y-m-d')
    : '');
@endphp

<!-- Type Field -->
<input type="hidden" name="type" value="{{ $entityType }}" />
<input type="hidden" name="type_id" value="{{ $entityTypeId }}" />
<input type="hidden" name="name" value="0" />

@if($useDocCreateUi)
<div class="rider-doc-create-split">
  <div class="rider-doc-create-info">
    <div class="rider-doc-create-cell">
      @if($suggest)
        <input type="hidden" name="suggested_name" id="suggested_name_input" value="{{ $suggest }}" />
        <label class="rider-doc-create-label">
          File name will be stored as: <strong class="text-danger" id="suggested_name_label">{{ $suggest }}</strong>
        </label>
      @else
        <label class="rider-doc-create-label" for="suggested_name_input">
          Document Name <small class="text-muted fw-normal">(Optional)</small>
        </label>
        <input type="text"
          name="suggested_name"
          id="suggested_name_input"
          class="form-control rider-doc-create-input"
          value="{{ $nameValue }}"
          placeholder="Leave blank to use the uploaded file name" />
        <small class="text-muted">Saved instead of the original file name when provided</small>
      @endif
    </div>

    <div class="rider-doc-create-cell">
      <label class="rider-doc-create-label" for="rider_expiry_date_input">
        Expiry Date <small class="text-muted fw-normal">(Optional)</small>
      </label>
      <input type="date"
        name="expiry_date"
        id="rider_expiry_date_input"
        class="form-control rider-doc-create-input"
        value="{{ $expiryValue }}" />
    </div>
  </div>

  <div class="rider-doc-create-file">
    @include('partials.universal_document_upload', [
      'name' => 'file_name',
      'id' => 'rider_doc_file_input',
      'label' => 'Document',
      'required' => !$editing,
      'accept' => '.jpg,.jpeg,.png,.pdf,.doc,.docx,image/jpeg,image/png,application/pdf',
      'labelClass' => 'rider-doc-create-label' . (!$editing ? ' req' : ''),
      'showHint' => true,
      'compact' => false,
      'variant' => 'dropzone',
      'uploadLabel' => 'Upload',
      'existingUrl' => ($editing && !empty($files->file_name))
        ? storage_url($files->type . '/' . $files->type_id . '/' . $files->file_name)
        : null,
      'existingName' => $editing ? ($files->name ?? $files->file_name ?? null) : null,
      'existingIsPdf' => $editing
        ? str_ends_with(strtolower((string) ($files->file_type ?? '')), 'pdf')
        : false,
    ])
    @if($editing && !empty($files->file_name))
      <small class="text-muted">Leave empty to keep the existing file.</small>
    @endif
  </div>
</div>
@else
@if($suggest)
<div class="col-12">
  <input type="hidden" name="suggested_name" id="suggested_name_input" value="{{ $suggest }}" />
  <label class=" pl-2">File Name Will Be stored As: <strong class="text-danger" id="suggested_name_label">{{ $suggest }}</strong></label>
</div>
@else
<div class="col-12">
  <label class=" pl-2">Suggest File Name<small class="text-muted"> (Optional)</small></label>
  <input type="text" name="suggested_name" id="suggested_name_input" class="form-control" style="height: 40px;" value="{{ $nameValue }}" />
  <small class="text-muted mb-3">This Will be Saved Instead of File Name</small>
</div>
@endif

<div class="col-12 mb-3">
  @include('partials.universal_document_upload', [
    'name' => 'file_name',
    'label' => 'Document',
    'required' => !$editing,
    'inputClass' => 'form-control',
    'labelClass' => 'pl-2',
    'showHint' => true,
  ])
  @if($editing && !empty($files->file_name))
    <small class="text-muted">Leave empty to keep the existing file.</small>
  @endif
</div>

<div class="col-12">
  <label class="pl-2">Expiry Date <small class="text-muted">(Optional)</small></label>
  <input type="date" name="expiry_date" class="form-control mb-3" style="height: 40px;" value="{{ $expiryValue }}" />
</div>
@endif
