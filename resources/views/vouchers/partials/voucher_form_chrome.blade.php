{{-- Shared New/Edit/Upload voucher modal chrome (wave header + rider form look) --}}
<style>
  #modalTop.vc-voucher-modal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 18px 48px rgba(15, 30, 54, 0.22);
  }
  #modalTop.vc-voucher-modal .modal-body {
    padding: 0;
    background: #dde4f4;
  }
  .vc-voucher-form {
    font-family: Inter, system-ui, sans-serif;
    color: #0f1e36;
  }
  .vc-voucher-form__body {
    padding: 14px;
  }
  .vc-voucher-form__card {
    background: #fff;
    border: 1px solid #E0ECFF;
    border-radius: 12px;
    padding: 14px;
    box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
  }
  .vc-voucher-form .uvf-form,
  .vc-voucher-form .rider-payment-form {
    padding: 0;
  }
  .vc-voucher-form .rpf-label {
    font-size: 11px;
    font-weight: 700;
    color: #51627F;
    margin-bottom: 4px;
  }
  .vc-voucher-form .form-control,
  .vc-voucher-form .form-select,
  .vc-voucher-form select.form-control,
  .vc-voucher-form .rpf-input {
    background: #fff !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 8px !important;
    min-height: 38px;
    padding: 7px 12px !important;
    font-size: 13px !important;
    font-weight: 600 !important;
    color: #0F1E36 !important;
    box-shadow: none !important;
  }
  .vc-voucher-form textarea.form-control {
    min-height: 96px;
    resize: vertical;
  }
  /* Ledger line narration — match single-row input height */
  .vc-voucher-form .uvf-lines-table textarea.form-control,
  .vc-voucher-form .uvf-lines-table textarea.rpf-input {
    min-height: 38px !important;
    height: 38px !important;
    max-height: 38px;
    padding-top: 7px !important;
    padding-bottom: 7px !important;
    line-height: 1.25 !important;
    resize: none;
    overflow-x: auto;
    overflow-y: hidden;
    white-space: nowrap;
  }
  .vc-voucher-form .form-control:focus,
  .vc-voucher-form .form-select:focus,
  .vc-voucher-form .rpf-input:focus {
    border-color: #93C5FD !important;
    border-left-color: #2F5FCF !important;
    box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
  }
  .vc-voucher-form .select2-container .select2-selection--single {
    min-height: 38px !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 8px !important;
    background: #fff !important;
  }
  .vc-voucher-form .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px !important;
    padding-left: 10px !important;
    color: #0F1E36 !important;
    font-weight: 600 !important;
    font-size: 13px !important;
  }
  .vc-voucher-form .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px !important;
  }
  .vc-voucher-form__ft {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    background: #fff;
    border-top: 1px solid #E0ECFF;
  }
  .vc-voucher-form .vc-form-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    min-height: 38px;
    padding: 8px 16px;
    border-radius: 9px;
    font: 700 13.5px Inter, system-ui, sans-serif;
    line-height: 1.2;
    cursor: pointer;
    text-decoration: none;
    appearance: none;
    border: 1px solid transparent;
    transition: background .18s ease, border-color .18s ease, color .18s ease, box-shadow .18s ease, transform .18s ease;
  }
  .vc-voucher-form .vc-form-btn--ghost {
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    border-color: #93C5FD;
    color: #2563EB;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
  }
  .vc-voucher-form .vc-form-btn--ghost:hover {
    background: #eff6ff;
    color: #1d4ed8;
  }
  .vc-voucher-form .vc-form-btn--primary {
    background: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%);
    border-color: #1E4B8E;
    color: #fff;
    box-shadow: 0 6px 16px rgba(30, 75, 142, 0.28);
  }
  .vc-voucher-form .vc-form-btn--primary:hover {
    filter: brightness(1.05);
    transform: translateY(-1px);
    color: #fff;
  }
  .vc-voucher-form .rpf-actions {
    display: none !important;
  }
</style>
<script>
(function () {
  var modal = document.getElementById('modalTop');
  if (!modal) return;
  modal.classList.add('vc-voucher-modal');
  var header = modal.querySelector('.modal-header');
  if (header) {
    if (window.NbWaveBanner && typeof window.NbWaveBanner.applyModal === 'function') {
      window.NbWaveBanner.applyModal(header, { plus: true });
    } else {
      header.classList.add('nb-wave-modal', 'nb-wave-modal--plus');
    }
  }
})();
</script>
