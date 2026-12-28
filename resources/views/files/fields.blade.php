@php
  $editing = isset($files) && $files;
  $entityType = $editing ? ($files->type ?? request('type')) : request('type');
  $entityTypeId = $editing ? ($files->type_id ?? request('type_id')) : request('type_id');
  $useDocCreateUi = in_array((string) $entityType, ['rider', 'bank', 'supplier', 'garage'], true);
  $useBikeDocUi = (string) $entityType === 'bike';
  $suggest = request('suggested_name') ?? false;
  $nameValue = old('suggested_name', $editing ? ($files->name ?? '') : ($suggest ?: request('suggested_name', '')));
  $selectedCompanyDocTypeId = old(
    'company_document_type_id',
    $editing
      ? ($files->field_values['company_document_type_id'] ?? $files->document_type_id ?? '')
      : request('company_document_type_id', '')
  );
  $expiryValue = old('expiry_date', $editing && $files->expiry_date
    ? \Illuminate\Support\Carbon::parse($files->expiry_date)->format('Y-m-d')
    : '');
  $isGeneralDocumentsForm = trim((string) $entityType) === '';
  $companyIdForDocs = (int) (\App\Support\CompanyContext::id() ?? 0);
  $companyDocumentTypes = $isGeneralDocumentsForm && $companyIdForDocs > 0
    ? \App\Models\CompanyDocumentType::activeForCompany($companyIdForDocs)
    : collect();
  $accept = '.jpg,.jpeg,.png,.pdf,.doc,.docx,image/jpeg,image/png,application/pdf';
  $existingUrl = null;
  $existingName = null;
  $existingIsPdf = false;
  if ($editing && !empty($files->file_name)) {
    $existingUrl = storage_url(\App\Http\Controllers\FilesController::storageRelativePath($files));
    $existingName = $files->name ?? $files->file_name;
    $existingIsPdf = str_ends_with(strtolower((string) ($files->file_type ?? '')), 'pdf');
  }
  $selectedDocLabel = 'Document';
  if ($selectedCompanyDocTypeId) {
    $selectedDoc = $companyDocumentTypes->firstWhere('id', (int) $selectedCompanyDocTypeId);
    if ($selectedDoc) {
      $selectedDocLabel = (string) $selectedDoc->name;
    }
  } elseif ($nameValue) {
    $selectedDocLabel = (string) $nameValue;
  }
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
      'accept' => $accept,
      'labelClass' => 'rider-doc-create-label' . (!$editing ? ' req' : ''),
      'showHint' => true,
      'compact' => false,
      'variant' => 'dropzone',
      'uploadLabel' => 'Upload',
      'existingUrl' => $existingUrl,
      'existingName' => $existingName,
      'existingIsPdf' => $existingIsPdf,
    ])
    @if($editing && !empty($files->file_name))
      <small class="text-muted">Leave empty to keep the existing file.</small>
    @endif
  </div>
</div>
@elseif($isGeneralDocumentsForm)
{{-- Documents module: same chrome as rider dual/single document upload modal --}}
<div class="rider-doc-upload rider-dz-ui" data-existing-any="{{ $editing ? '1' : '0' }}">
  <div class="rider-dz-grid rider-dz-grid-single">
    <div class="rider-dz-card {{ $existingUrl ? 'has-file' : '' }}">
      <h4>
        <span id="docsUploadCardTitle">{{ $selectedDocLabel }}</span>
        @if($existingUrl)
          <em>Uploaded</em>
        @else
          <em class="miss">Required</em>
        @endif
      </h4>
      <div class="rider-dz-in">
        @include('partials.universal_document_upload', [
          'name' => 'file_name',
          'id' => 'documents_module_file_input',
          'label' => 'DOCUMENT FILE',
          'required' => !$editing,
          'accept' => $accept,
          'showHint' => !$existingUrl,
          'compact' => false,
          'variant' => 'dropzone',
          'uploadLabel' => 'Upload',
          'existingUrl' => $existingUrl,
          'existingName' => $existingName,
          'existingIsPdf' => $existingIsPdf,
        ])
        @if($existingUrl)
          <span class="rider-dz-chip">✓ Current file</span>
          <a class="rider-dz-view" href="{{ $existingUrl }}" target="_blank" rel="noopener">View file</a>
          <span class="rider-dz-note">Upload only if you want to replace it</span>
        @endif
      </div>
    </div>
  </div>

  <div class="rider-dz-card rider-dz-details">
    <h4><span>Document details</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      <div class="row g-3 text-start">
        <div class="col-md-6">
          <label class="form-label" for="company_document_type_id">Document <span class="text-danger">*</span></label>
          @if($companyDocumentTypes->isNotEmpty())
            <select name="company_document_type_id" id="company_document_type_id" class="form-control form-select" required>
              <option value="">Select from company documents</option>
              @foreach($companyDocumentTypes as $docType)
                <option
                  value="{{ $docType->id }}"
                  data-name="{{ $docType->name }}"
                  {{ (string) $selectedCompanyDocTypeId === (string) $docType->id || $nameValue === $docType->name ? 'selected' : '' }}
                >{{ $docType->name }}</option>
              @endforeach
            </select>
            <input type="hidden" name="suggested_name" id="suggested_name_input" value="{{ $nameValue }}">
            <small class="text-muted">Names come from Settings → Company Details → Documents</small>
          @else
            <input type="text"
              name="suggested_name"
              id="suggested_name_input"
              class="form-control"
              value="{{ $nameValue }}"
              placeholder="Document name"
              required>
          @endif
        </div>
        <div class="col-md-6">
          <label class="form-label" for="docs_expiry_date">Expiry date</label>
          <input type="date" name="expiry_date" id="docs_expiry_date" class="form-control" value="{{ $expiryValue }}">
        </div>
        <div class="col-md-6">
          <label class="form-label" for="docs_number">Number</label>
          <input
            type="text"
            name="document_number"
            id="docs_number"
            class="form-control"
            value="{{ old('document_number', $editing ? data_get($files->field_values, 'number', '') : '') }}"
            placeholder="Number"
          >
        </div>
      </div>
    </div>
  </div>
</div>

<div class="rider-dz-footer">
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>{{ $editing ? 'Update Document' : 'Save Document' }}
  </button>
</div>

@include('files.partials.documents_upload_modal_styles')

<script>
  (function () {
    var sel = document.getElementById('company_document_type_id');
    var nameInput = document.getElementById('suggested_name_input');
    var titleEl = document.getElementById('docsUploadCardTitle');
    if (!sel || !nameInput) return;
    function syncName() {
      var opt = sel.options[sel.selectedIndex];
      var name = opt && opt.getAttribute('data-name') ? opt.getAttribute('data-name') : '';
      nameInput.value = name;
      if (titleEl) titleEl.textContent = name || 'Document';
    }
    sel.addEventListener('change', syncName);
    if (window.jQuery) {
      jQuery(sel).on('change', syncName);
      if (jQuery.fn.select2) {
        jQuery(sel).select2({
          width: '100%',
          dropdownParent: jQuery(sel).closest('.modal-content, body')
        });
      }
    }
    syncName();
  })();
</script>
@elseif($useBikeDocUi)
@php
  $bikeCardTitle = $suggest ?: ($nameValue !== '' ? $nameValue : 'Document');
@endphp
<div class="rider-doc-upload rider-dz-ui" data-existing-any="{{ $existingUrl ? '1' : '0' }}">
  <div class="rider-dz-grid rider-dz-grid-single">
    <div class="rider-dz-card {{ $existingUrl ? 'has-file' : '' }}">
      <h4>
        <span id="bikeUploadCardTitle">{{ $bikeCardTitle }}</span>
        @if($existingUrl)
          <em>Uploaded</em>
        @else
          <em class="miss">Required</em>
        @endif
      </h4>
      <div class="rider-dz-in">
        @include('partials.universal_document_upload', [
          'name' => 'file_name',
          'id' => 'bike_doc_file_input',
          'label' => strtoupper($bikeCardTitle) . ' FILE',
          'required' => !$editing,
          'accept' => $accept,
          'showHint' => !$existingUrl,
          'compact' => false,
          'variant' => 'dropzone',
          'uploadLabel' => 'Upload',
          'existingUrl' => $existingUrl,
          'existingName' => $existingName,
          'existingIsPdf' => $existingIsPdf,
        ])
        @if($existingUrl)
          <span class="rider-dz-chip">✓ Current file</span>
          <a class="rider-dz-view" href="{{ $existingUrl }}" target="_blank" rel="noopener">View file</a>
          <span class="rider-dz-note">Upload only if you want to replace it</span>
        @endif
      </div>
    </div>
  </div>

  <div class="rider-dz-card rider-dz-details">
    <h4><span>Document details</span></h4>
    <div class="rider-dz-in rider-dz-details-body">
      <div class="row g-3 text-start">
        @if($suggest)
          <input type="hidden" name="suggested_name" id="suggested_name_input" value="{{ $suggest }}" />
        @else
          <div class="col-12">
            <label class="form-label" for="suggested_name_input">Document name</label>
            <input type="text"
              name="suggested_name"
              id="suggested_name_input"
              class="form-control"
              value="{{ $nameValue }}"
              placeholder="Leave blank to use the uploaded file name" />
          </div>
        @endif
        <div class="col-12">
          <label class="form-label" for="bike_expiry_date">Expiry date</label>
          <input type="date" name="expiry_date" id="bike_expiry_date" class="form-control" value="{{ $expiryValue }}" />
        </div>
      </div>
    </div>
  </div>
</div>

<div class="rider-dz-footer">
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>{{ $editing ? 'Update Document' : 'Save Document' }}
  </button>
</div>

@include('files.partials.documents_upload_modal_styles')
<style>
  .modal:has(#bike_doc_file_input) .modal-dialog,
  .modal:has(#bike_doc_file_input) .modal-content {
    max-height: calc(100vh - 1.5rem);
  }
  .modal:has(#bike_doc_file_input) .modal-content {
    display: flex;
    flex-direction: column;
  }
  .modal:has(#bike_doc_file_input) .modal-body {
    overflow-y: auto !important;
    max-height: calc(100vh - 6.5rem);
  }
</style>

@if(!$suggest)
<script>
  (function () {
    var nameInput = document.getElementById('suggested_name_input');
    var titleEl = document.getElementById('bikeUploadCardTitle');
    if (!nameInput || !titleEl) return;
    nameInput.addEventListener('input', function () {
      titleEl.textContent = (nameInput.value || '').trim() || 'Document';
    });
  })();
</script>
@endif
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
