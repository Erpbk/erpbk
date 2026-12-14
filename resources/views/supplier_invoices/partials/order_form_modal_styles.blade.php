<style>
  .supplier-invoice-form .rider-dz-footer,
  .supplier-po-form .rider-dz-footer {
    display: flex;
    justify-content: flex-end;
    gap: 8px;
    margin-top: 14px;
  }
  .supplier-invoice-form .rider-btn-muted,
  .supplier-po-form .rider-btn-muted {
    background: #e2e8f0;
    color: #334155;
  }
  .supplier-invoice-form .rider-dz-details-body textarea.form-control,
  .supplier-po-form .rider-dz-details-body textarea.form-control {
    height: auto;
    min-height: 88px;
    padding-top: 10px;
    padding-bottom: 10px;
  }
  .supplier-invoice-form .inv-items-head,
  .supplier-po-form .inv-items-head {
    display: grid;
    grid-template-columns: var(--inv-items-cols, 2.2fr .7fr .9fr .7fr .9fr 1fr .5fr);
    gap: 8px;
    padding: 8px 4px;
    margin-bottom: 8px;
    border-bottom: 1px solid #E2E8F2;
  }
  .supplier-invoice-form .inv-items-head span,
  .supplier-po-form .inv-items-head span {
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .03em;
    color: #64748B;
  }
  .supplier-invoice-form #rows-container > .row,
  .supplier-po-form #rows-container > .row {
    display: grid;
    grid-template-columns: var(--inv-items-cols, 2.2fr .7fr .9fr .7fr .9fr 1fr .5fr);
    gap: 8px;
    align-items: start;
    margin: 0 0 10px !important;
  }
  .supplier-invoice-form #rows-container > .row > [class*="col-"],
  .supplier-invoice-form #rows-container > .row > .form-group,
  .supplier-po-form #rows-container > .row > [class*="col-"],
  .supplier-po-form #rows-container > .row > .form-group {
    width: auto !important;
    max-width: none !important;
    flex: none !important;
    padding: 0 !important;
    margin: 0 !important;
  }
  .supplier-invoice-form .inv-add-item,
  .supplier-po-form .inv-add-item {
    border: 1px dashed #93C5FD;
    background: #EFF6FF;
    color: #1D4ED8;
    font-weight: 600;
  }
  .supplier-invoice-form .inv-totals-area,
  .supplier-po-form .inv-totals-area {
    display: grid;
    grid-template-columns: 1.2fr .8fr;
    gap: 16px;
    align-items: start;
  }
  @media (max-width: 768px) {
    .supplier-invoice-form .inv-totals-area,
    .supplier-po-form .inv-totals-area {
      grid-template-columns: 1fr;
    }
  }
  .supplier-invoice-form .inv-summary-row,
  .supplier-po-form .inv-summary-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    padding: 6px 0;
    color: #334155;
  }
  .supplier-invoice-form .inv-summary-total,
  .supplier-po-form .inv-summary-total {
    margin-top: 8px;
    padding: 10px 14px;
    border-radius: 10px;
    background: linear-gradient(100deg, #2F5FCF, #3B7BE6 55%, #7AB0F5);
    color: #fff;
    font-weight: 700;
    border-top: 0;
  }
  .supplier-invoice-form .inv-summary-total .inv-summary-value,
  .supplier-po-form .inv-summary-total .inv-summary-value {
    color: #fff;
    font-size: 1.05rem;
  }
  .supplier-invoice-form .btn-remove-row,
  .supplier-po-form .btn-remove-row {
    color: #DC2626;
  }
  .supplier-invoice-form .si-attachment-col .document-scan-field--dropzone {
    width: 100%;
  }
  .supplier-invoice-form .si-attachment-col .document-scan-field--dropzone .document-scan-dropzone-wrap {
    max-width: 100%;
    margin: 0;
  }
  .supplier-invoice-form .si-attachment-col .document-scan-field--dropzone .document-scan-dropzone {
    min-height: 140px;
    width: 100%;
  }
  .supplier-invoice-form .si-attachment-col .document-scan-field--dropzone .document-scan-dropzone-actions {
    max-width: 100%;
    width: 100%;
  }
  .supplier-invoice-form .si-attachment-col .document-scan-field--dropzone .document-scan-dropzone-actions .btn {
    max-width: 100%;
  }
</style>
