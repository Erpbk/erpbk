@once
<style id="bike-assign-modal-styles">
  .bike-assign-form .form-group {
    margin-bottom: 0.9rem;
  }

  .bike-assign-form .bike-assign-identity {
    margin-bottom: 12px;
  }

  .bike-assign-form .bike-assign-hint {
    display: block;
    margin-top: 4px;
    color: #6b7280;
    font-size: 12px;
    font-weight: 500;
  }

  .bike-assign-layout {
    display: grid;
    grid-template-columns: minmax(0, 1.2fr) minmax(260px, 0.8fr);
    gap: 16px 18px;
    align-items: start;
  }

  .bike-assign-layout.is-single {
    grid-template-columns: 1fr;
  }

  .bike-assign-fields {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 14px;
    align-items: start;
  }

  .bike-assign-fields > .form-group,
  .bike-assign-fields > [class*="col-"],
  .bike-assign-upload > .form-group,
  .bike-assign-upload > [class*="col-"] {
    width: auto !important;
    max-width: none !important;
    flex: none !important;
    padding-left: 0 !important;
    padding-right: 0 !important;
    margin-bottom: 0 !important;
  }

  .bike-assign-fields > .bike-assign-span,
  .bike-assign-fields > .col-md-12,
  .bike-assign-fields > textarea,
  .bike-assign-upload > .form-group,
  .bike-assign-upload > [class*="col-"] {
    grid-column: 1 / -1;
    width: 100% !important;
  }

  .bike-assign-actions {
    display: flex;
    justify-content: flex-end;
    margin-top: 14px;
  }

  @media (max-width: 767.98px) {
    .bike-assign-layout,
    .bike-assign-fields {
      grid-template-columns: 1fr;
    }
  }

  .bike-assign-form label {
    display: block;
    margin-bottom: 4px;
    color: #51627F;
    font-size: 11.5px;
    font-weight: 700;
    letter-spacing: 0.01em;
  }

  .bike-assign-form .form-control,
  .bike-assign-form .form-select,
  .bike-assign-form .select2-container--default .select2-selection--single {
    background: #fff !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 8px !important;
    min-height: 38px !important;
    color: #0F1E36 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    box-shadow: none !important;
  }

  .bike-assign-form .form-control,
  .bike-assign-form .form-select {
    height: 38px;
    padding: 7px 12px !important;
  }

  .bike-assign-form textarea.form-control {
    height: auto;
    min-height: 88px !important;
  }

  .bike-assign-form .form-control[readonly],
  .bike-assign-form .form-control:disabled {
    background: #f9fafb !important;
    color: #374151 !important;
  }

  .bike-assign-form .form-control:focus,
  .bike-assign-form .form-select:focus,
  .bike-assign-form .select2-container--default.select2-container--focus .select2-selection--single,
  .bike-assign-form .select2-container--default.select2-container--open .select2-selection--single {
    border-color: #93C5FD !important;
    border-left-color: #2F5FCF !important;
    box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
  }

  .bike-assign-form .select2-container {
    width: 100% !important;
  }

  .bike-assign-form .select2-container--default .select2-selection--single {
    position: relative !important;
    display: flex !important;
    align-items: center !important;
    height: 38px !important;
    padding: 0 58px 0 10px !important;
  }

  .bike-assign-form .select2-container--default .select2-selection--single .select2-selection__rendered {
    padding: 0 !important;
    line-height: 22px !important;
    color: #0F1E36 !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .bike-assign-form .select2-container--default .select2-selection--single .select2-selection__arrow {
    position: absolute !important;
    height: 100% !important;
    top: 0 !important;
    right: 6px !important;
    width: 18px !important;
  }

  .bike-assign-form .select2-container--default .select2-selection--single .select2-selection__clear {
    position: absolute !important;
    right: 28px !important;
    top: 50% !important;
    transform: translateY(-50%);
    margin: 0 !important;
    float: none !important;
    width: 20px !important;
    height: 20px !important;
    border-radius: 999px !important;
    background: #EEF2FF !important;
    border: 1px solid #C7D2FE !important;
    color: transparent !important;
    font-size: 0 !important;
    line-height: 0 !important;
    display: inline-flex !important;
    align-items: center !important;
    justify-content: center !important;
    z-index: 2;
  }

  .bike-assign-form .select2-container--default .select2-selection--single .select2-selection__clear::before {
    content: "×";
    color: #1E4B8E !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    line-height: 1 !important;
  }

  .bike-condition-attach-box {
    border: 1.5px dashed #7aa2d8;
    border-radius: 0.6rem;
    background: #eef4fb;
    padding: 1rem 0.85rem 0.85rem;
    min-height: 220px;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
  }

  .bike-condition-attach-box .document-scan-dropzone {
    width: 168px;
    height: 168px;
    background: #fff;
    border: 2px dashed #004aad;
    border-radius: 14px;
  }

  .bike-condition-attach-box .document-scan-dropzone-actions {
    width: 168px;
  }

  .bike-condition-attach-box .document-scan-dropzone-actions .btn {
    border-color: #3a6db5;
    color: #1e4b8f;
    background: #fff;
    font-weight: 600;
  }

  .bike-condition-attach-box .document-scan-selected,
  .bike-condition-attach-box .bike-condition-attach-hint {
    text-align: center;
    font-size: 0.75rem;
    color: #6b7280;
  }

  .bike-condition-attach-box .condition-images-preview {
    width: 100%;
    justify-content: center;
    margin-top: 0.65rem;
  }

  .bike-assign-form .bike-assign-save {
    min-width: 88px;
    border-radius: 8px;
    font-weight: 700;
  }
</style>
@endonce
