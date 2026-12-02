@php
  $isDual = \App\Support\RiderDocumentChecklist::isDualType($docType);
  $title = \App\Support\RiderDocumentChecklist::cleanDocumentLabel(
    $docType->label ?: '',
    $isDual ? ($docType->front_label ?: $docType->key) : ($docType->key ?: '')
  );
  $accept = '.jpg,.jpeg,.png,.pdf,.doc,.docx,image/jpeg,image/png,application/pdf';
  $existingAny = (bool) ($existingAny ?? false);
  $fieldValue = static function ($values, $key) {
    if (!is_array($values) || !array_key_exists($key, $values)) {
      return '';
    }
    $v = $values[$key];
    if ($v === null || $v === '' || (is_string($v) && strtolower(trim($v)) === 'null')) {
      return '';
    }
    return $v;
  };
  $sideKeySlug = static function (string $label, string $fallback): string {
    $slug = strtolower(preg_replace('/[^a-z0-9]+/i', '_', $label) ?? '');
    $slug = trim($slug, '_');

    return $slug !== '' ? $slug : $fallback;
  };
@endphp

{!! Form::open([
  'url' => route('files.rider-document-upload.store', ['rider' => $riders->id, 'documentType' => $docType->id]),
  'method' => 'POST',
  'id' => 'formajax',
  'enctype' => 'multipart/form-data',
  'class' => 'rider-doc-upload-form',
]) !!}

<div class="rider-doc-upload rider-dz-ui" data-existing-any="{{ $existingAny ? '1' : '0' }}">
  @if($isDual)
    @php
      $sharedFields = $shared['fields'] ?? collect();
      $sharedValues = $shared['values'] ?? [];
    @endphp

    <div class="rider-dz-grid">
      @foreach(['front' => $front, 'back' => $back] as $sideKey => $side)
        @php
          $sideLabel = $sideKey === 'front'
            ? ($docType->front_label ?: ($side['subtype']->label ?? 'Front'))
            : ($docType->back_label ?: ($side['subtype']->label ?? 'Back'));
          $existing = $side['file'] ?? null;
          $existingUrl = $existing
            ? storage_url($existing->type . '/' . $existing->type_id . '/' . $existing->file_name)
            : null;
          $needsFile = !$existing;
          $chipKey = $sideKeySlug($sideLabel, $sideKey === 'front' ? 'passport_front' : 'passport_back');
        @endphp
        <div class="rider-dz-card {{ $existing ? 'has-file' : '' }}">
          <h4>
            <span>{{ $sideLabel }}</span>
            @if($existing)
              <em>Uploaded</em>
            @else
              <em class="miss">Required</em>
            @endif
          </h4>
          <div class="rider-dz-in">
            @include('partials.universal_document_upload', [
              'name' => 'sides['.$sideKey.'][file]',
              'id' => 'rider_doc_'.$docType->id.'_'.$sideKey.'_file',
              'label' => strtoupper($sideLabel) . ' FILE',
              'required' => $needsFile,
              'accept' => $accept,
              'showHint' => !$existing,
              'compact' => false,
              'variant' => 'dropzone',
              'uploadLabel' => 'Upload',
              'existingUrl' => $existingUrl,
              'existingName' => $existing->name ?? ($existing->file_name ?? null),
              'existingIsPdf' => $existing ? str_ends_with(strtolower((string) $existing->file_type), 'pdf') : false,
            ])
            @if($existing && $existingUrl)
              <span class="rider-dz-chip">✓ Current: {{ $chipKey }}</span>
              <a class="rider-dz-view" href="{{ $existingUrl }}" target="_blank" rel="noopener">View file</a>
              <span class="rider-dz-note">Upload only if you want to replace it</span>
            @endif
          </div>
        </div>
      @endforeach
    </div>

    @if($sharedFields->isNotEmpty())
      <div class="rider-dz-card rider-dz-details">
        <h4><span>Document details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
          <div class="row g-3 text-start">
            @foreach($sharedFields as $field)
              @include('files._rider_document_field', [
                'field' => $field,
                'val' => $fieldValue($sharedValues, $field->key),
                'fname' => 'field_values['.$field->key.']',
              ])
            @endforeach
          </div>
        </div>
      </div>
    @endif
  @else
    @php
      $side = $main ?? ['file' => null, 'fields' => collect(), 'values' => []];
      $existing = $side['file'] ?? null;
      $existingUrl = $existing
        ? storage_url($existing->type . '/' . $existing->type_id . '/' . $existing->file_name)
        : null;
      $values = $side['values'] ?? [];
      $fields = $side['fields'] ?? collect();
      $needsFile = !$existing;
      $chipKey = $sideKeySlug($title, 'document');
    @endphp

    <div class="rider-dz-grid rider-dz-grid-single">
      <div class="rider-dz-card {{ $existing ? 'has-file' : '' }}">
        <h4>
          <span>{{ $title }}</span>
          @if($existing)
            <em>Uploaded</em>
          @else
            <em class="miss">Required</em>
          @endif
        </h4>
        <div class="rider-dz-in">
          @include('partials.universal_document_upload', [
            'name' => 'sides[main][file]',
            'id' => 'rider_doc_'.$docType->id.'_main_file',
            'label' => strtoupper($title) . ' FILE',
            'required' => $needsFile,
            'accept' => $accept,
            'showHint' => !$existing,
            'compact' => false,
            'variant' => 'dropzone',
            'uploadLabel' => 'Upload',
            'existingUrl' => $existingUrl,
            'existingName' => $existing->name ?? ($existing->file_name ?? null),
            'existingIsPdf' => $existing ? str_ends_with(strtolower((string) $existing->file_type), 'pdf') : false,
          ])
          @if($existing && $existingUrl)
            <span class="rider-dz-chip">✓ Current: {{ $chipKey }}</span>
            <a class="rider-dz-view" href="{{ $existingUrl }}" target="_blank" rel="noopener">View file</a>
            <span class="rider-dz-note">Upload only if you want to replace it</span>
          @endif
        </div>
      </div>
    </div>

    @if($fields->isNotEmpty())
      <div class="rider-dz-card rider-dz-details">
        <h4><span>Document details</span></h4>
        <div class="rider-dz-in rider-dz-details-body">
          <div class="row g-3 text-start">
            @foreach($fields as $field)
              @include('files._rider_document_field', [
                'field' => $field,
                'val' => $fieldValue($values, $field->key),
                'fname' => 'sides[main][field_values]['.$field->key.']',
              ])
            @endforeach
          </div>
        </div>
      </div>
    @endif
  @endif
</div>

<div class="rider-dz-footer">
  <button type="submit" class="rider-btn">
    <i class="ti ti-device-floppy"></i>{{ $existingAny ? 'Update Document' : 'Save Document' }}
  </button>
</div>

{!! Form::close() !!}

<style>
  /* Modal chrome — solid blue header + yellow accent + dark close (demo) */
  .modal:has(.rider-doc-upload-form) .modal-content {
    border: 0;
    border-radius: 12px;
    overflow: hidden;
    box-shadow: 0 18px 40px rgba(15, 23, 42, .28);
  }
  .modal:has(.rider-doc-upload-form) .modal-header {
    position: relative;
    background: #3B71DB !important;
    border: 0 !important;
    border-bottom: 0 !important;
    border-left: 4px solid #F4BD1A !important;
    color: #fff !important;
    padding: 14px 52px 14px 18px !important;
    box-shadow: 0 2px 8px rgba(15, 23, 42, .12);
    align-items: center;
    overflow: hidden;
    border-top-left-radius: 12px;
    border-top-right-radius: 12px;
  }
  .modal:has(.rider-doc-upload-form) .modal-title {
    color: #fff !important;
    font-weight: 700 !important;
    font-size: 18px !important;
    letter-spacing: .01em;
    margin: 0 !important;
  }
  .modal:has(.rider-doc-upload-form) .modal-header .btn-close {
    position: absolute;
    top: 50%;
    right: 14px;
    transform: translateY(-50%);
    width: 32px !important;
    height: 32px !important;
    min-width: 32px !important;
    min-height: 32px !important;
    padding: 0 !important;
    margin: 0 !important;
    opacity: 1 !important;
    border: 0 !important;
    border-radius: 8px !important;
    box-shadow: none !important;
    filter: none !important;
    cursor: pointer;
    pointer-events: auto !important;
    z-index: 6;
    background-color: #ffffff !important;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 16 16' fill='%230F1E36'%3e%3cpath d='M.293.293a1 1 0 011.414 0L8 6.586 14.293.293a1 1 0 111.414 1.414L9.414 8l6.293 6.293a1 1 0 01-1.414 1.414L8 9.414l-6.293 6.293a1 1 0 01-1.414-1.414L6.586 8 .293 1.707a1 1 0 010-1.414z'/%3e%3c/svg%3e") !important;
    background-size: 12px 12px !important;
    background-position: center !important;
    background-repeat: no-repeat !important;
  }
  .modal:has(.rider-doc-upload-form) .modal-header .btn-close::before,
  .modal:has(.rider-doc-upload-form) .modal-header .btn-close::after {
    content: none !important;
    display: none !important;
  }
  .modal:has(.rider-doc-upload-form) .modal-header .btn-close:hover {
    background-color: #F8FAFC !important;
    opacity: 1 !important;
  }
  .modal:has(.rider-doc-upload-form) .modal-body {
    padding: 18px 18px 8px !important;
    background: #fff;
  }
  .modal:has(.rider-doc-upload-form) .modal-footer {
    display: none !important;
  }

  .rider-dz-ui { color: #0F1E36; }
  .rider-dz-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
    margin-bottom: 14px;
  }
  .rider-dz-grid-single { grid-template-columns: 1fr; max-width: 420px; margin-left: auto; margin-right: auto; }
  .rider-dz-card {
    border: 1px solid #E2E8F2;
    border-radius: 12px;
    overflow: hidden;
    background: #fff;
  }
  .rider-dz-card > h4 {
    margin: 0;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background: linear-gradient(100deg, #2F5FCF, #3B7BE6 55%, #7AB0F5);
    border-left: 4px solid #F2A900;
    color: #fff;
    font-size: 14px;
    font-weight: 700;
    padding: 10px 12px;
  }
  .rider-dz-card > h4 em {
    font-style: normal;
    background: #DCFCE7;
    color: #15803D;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
  }
  .rider-dz-card > h4 em.miss {
    background: #FEF3C7;
    color: #B45309;
  }
  .rider-dz-in {
    padding: 12px 14px 14px;
    text-align: center;
    position: relative;
  }
  .rider-dz-details { margin-top: 4px; }
  .rider-dz-details-body { text-align: left !important; }
  .rider-dz-details-body .form-label {
    display: block;
    font-size: 11.5px;
    font-weight: 700;
    color: #51627F;
    text-transform: uppercase;
    letter-spacing: .04em;
  }
  .rider-dz-details-body .form-control,
  .rider-dz-details-body .form-select {
    height: 40px;
    border: 1px solid #BFDBFE;
    border-radius: 11px;
    box-shadow: 0 0 0 3px rgba(147,197,253,.28);
  }

  /* Restyle universal dropzone to demo look */
  .rider-dz-ui .document-scan-field--dropzone .form-label {
    text-align: left;
    font-size: 11.5px;
    font-weight: 700;
    color: #51627F;
    text-transform: uppercase;
    letter-spacing: .04em;
    margin-bottom: 8px;
  }
  .rider-dz-ui .document-scan-field--dropzone .document-scan-dropzone {
    width: 100%;
    max-width: 160px;
    height: 140px;
    margin: 0 auto;
    border: 2px dashed #2563EB !important;
    border-radius: 12px !important;
    background: #fff !important;
    position: relative;
  }
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone {
    background: #525659 !important;
    border-style: solid !important;
    border-color: #BFDBFE !important;
  }
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone::after {
    content: "Current file";
    position: absolute;
    left: 10px;
    bottom: 10px;
    background: #2563EB;
    color: #fff;
    font-size: 11px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    pointer-events: none;
    z-index: 3;
  }
  .rider-dz-ui .document-scan-dropzone-placeholder {
    color: #64748B;
    font-weight: 600;
    padding: 8px !important;
    gap: 4px !important;
  }
  .rider-dz-ui .document-scan-dropzone-placeholder .document-scan-dropzone-icon {
    font-size: 28px !important;
  }
  .rider-dz-ui .document-scan-dropzone-placeholder .document-scan-dropzone-text {
    font-size: 12px !important;
  }
  .rider-dz-ui .document-scan-dropzone-wrap {
    position: relative;
    max-width: 160px;
    margin: 0 auto;
    width: 100%;
  }
  .rider-dz-ui .document-scan-dropzone-actions {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 5px;
    margin-top: 8px;
    width: 100% !important;
    max-width: 160px;
  }
  .rider-dz-ui .document-scan-dropzone-actions .btn {
    display: block;
    margin: 0 auto;
    height: 30px;
    width: 100%;
    max-width: 160px;
    border-radius: 8px !important;
    border: 1px solid #BFDBFE !important;
    background: #fff !important;
    color: #2563EB !important;
    font-weight: 700 !important;
    font-size: 12px !important;
  }
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone-pdf,
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone-pdf span {
    color: #E5E7EB !important;
  }
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone-pdf i {
    color: #FCA5A5 !important;
  }
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone:hover,
  .rider-dz-ui .rider-dz-card.has-file .document-scan-dropzone:focus {
    background: #525659 !important;
    border-color: #93C5FD !important;
  }
  .rider-dz-ui .document-scan-scanner-btn,
  .rider-dz-ui .document-scan-dropzone-actions .btn-outline-secondary {
    color: #94A3B8 !important;
    border-color: #E2E8F0 !important;
  }
  .rider-dz-ui .document-scan-selected { display: none !important; }
  .rider-dz-ui .document-scan-hint-desktop,
  .rider-dz-ui .document-scan-hint-mobile {
    font-size: 12px;
    color: #64748B;
    margin-top: 8px;
    line-height: 1.5;
  }
  .rider-dz-ui .rider-dz-card.has-file .document-scan-hint-desktop,
  .rider-dz-ui .rider-dz-card.has-file .document-scan-hint-mobile {
    display: none !important;
  }

  .rider-dz-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    margin-top: 10px;
    padding: 4px 12px;
    border-radius: 20px;
    background: #DCFCE7;
    color: #15803D;
    font-size: 12px;
    font-weight: 700;
  }
  .rider-dz-view {
    display: inline-flex;
    margin: 8px auto 0;
    height: 30px;
    align-items: center;
    padding: 0 14px;
    border: 1px solid #BFDBFE;
    border-radius: 9px;
    color: #2563EB;
    font-weight: 700;
    font-size: 13px;
    text-decoration: none;
  }
  .rider-dz-view:hover { background: #F2F4FF; color: #2563EB; }
  .rider-dz-note {
    display: block;
    font-size: 12px;
    color: #64748B;
    margin-top: 4px;
  }

  .rider-dz-footer {
    display: flex;
    justify-content: flex-end;
    gap: 12px;
    margin: 10px 0 4px;
    padding: 14px 0 6px;
    border-top: 1px solid #EEF2F8;
  }
  .rider-dz-footer .rider-btn {
    position: relative !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    gap: 5px !important;
    height: auto !important;
    min-height: 0 !important;
    padding: 7px 12px !important;
    border: 1px solid #93C5FD !important;
    border-radius: 9px !important;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
    color: #2563EB !important;
    font-weight: 700 !important;
    font-size: 13.5px !important;
    line-height: 1.2 !important;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
    cursor: pointer;
  }
  .rider-dz-footer .rider-btn::after {
    content: "" !important;
    display: block !important;
    position: absolute !important;
    left: -1px !important;
    right: -1px !important;
    bottom: -1px !important;
    height: 9px !important;
    border: 0 !important;
    border-bottom: 4px solid #2563EB !important;
    border-left: 1.5px solid #2563EB !important;
    border-right: 1.5px solid #2563EB !important;
    border-radius: 0 0 9px 9px !important;
    pointer-events: none !important;
  }
  .rider-dz-footer .rider-btn > i,
  .rider-dz-footer .rider-btn > .ti {
    font-size: 15px !important;
    color: inherit !important;
  }
  .rider-dz-footer .rider-btn:hover {
    background: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%) !important;
    border-color: #1E4B8E !important;
    color: #fff !important;
  }
  .rider-dz-footer .rider-btn:hover::after {
    border-bottom-color: #1E3A8A !important;
    border-left-color: #1E3A8A !important;
    border-right-color: #1E3A8A !important;
  }
  .rider-dz-footer .rider-btn:hover > i,
  .rider-dz-footer .rider-btn:hover > .ti {
    color: #fff !important;
  }

  @media (max-width: 767.98px) {
    .rider-dz-grid { grid-template-columns: 1fr; }
  }
</style>
