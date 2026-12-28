{{-- Shared New/Edit Account modal chrome (wave header + rider form look) --}}
<style>
  #modalTop.coa-account-modal .modal-content {
    border: 0;
    border-radius: 16px;
    overflow: hidden;
    box-shadow: 0 18px 48px rgba(15, 30, 54, 0.22);
  }
  #modalTop.coa-account-modal .modal-body {
    padding: 0;
    background: #dde4f4;
  }
  .coa-account-form {
    font-family: Inter, system-ui, sans-serif;
    color: #0f1e36;
  }
  .coa-account-form__body {
    padding: 14px;
  }
  .coa-account-form__card {
    background: #fff;
    border: 1px solid #E0ECFF;
    border-radius: 12px;
    padding: 14px;
    box-shadow: 0 1px 2px rgba(30, 64, 175, 0.04);
  }
  .coa-account-form .coa-form-alert {
    margin: 0 0 14px;
    padding: 10px 12px;
    border-radius: 10px;
    border: 1px solid #fcd34d;
    background: #fffbeb;
    color: #92400e;
    font-size: 12.5px;
    font-weight: 600;
    line-height: 1.4;
  }
  .coa-account-form .coa-form-alert b { font-weight: 800; }
  .coa-account-form .coa-form-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 12px 14px;
  }
  .coa-account-form .coa-form-field {
    margin: 0 !important;
    padding: 0 !important;
    min-width: 0;
  }
  .coa-account-form .coa-form-field.is-full {
    grid-column: 1 / -1;
  }
  .coa-account-form .coa-form-field > label,
  .coa-account-form .coa-form-field .control-label {
    display: block;
    margin: 0 0 4px !important;
    font-size: 11px;
    font-weight: 700;
    color: #51627F;
  }
  .coa-account-form .coa-form-field > label.required::after,
  .coa-account-form .coa-form-field .required::after {
    content: " *";
    color: #dc2626;
  }
  .coa-account-form .form-control,
  .coa-account-form .form-select,
  .coa-account-form select.form-control {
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
  .coa-account-form textarea.form-control {
    min-height: 96px;
    resize: vertical;
  }
  .coa-account-form .form-control:focus,
  .coa-account-form .form-select:focus {
    border-color: #93C5FD !important;
    border-left-color: #2F5FCF !important;
    box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
  }
  .coa-account-form .select2-container .select2-selection--single {
    min-height: 38px !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 8px !important;
    background: #fff !important;
  }
  .coa-account-form .select2-container--default .select2-selection--single .select2-selection__rendered {
    line-height: 36px !important;
    padding-left: 10px !important;
    color: #0F1E36 !important;
    font-weight: 600 !important;
    font-size: 13px !important;
  }
  .coa-account-form .select2-container--default .select2-selection--single .select2-selection__arrow {
    height: 36px !important;
  }
  .coa-account-form .coa-check {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 38px;
    margin: 0;
    padding: 0;
  }
  .coa-account-form .coa-check .form-check-input {
    width: 18px;
    height: 18px;
    margin: 0;
    border-color: #93C5FD;
  }
  .coa-account-form .coa-check .form-check-input:checked {
    background-color: #2563EB;
    border-color: #2563EB;
  }
  .coa-account-form .coa-check label {
    margin: 0 !important;
    font-size: 13px;
    font-weight: 700;
    color: #0F1E36;
  }
  .coa-account-form__ft {
    display: flex;
    justify-content: flex-end;
    align-items: center;
    gap: 10px;
    padding: 12px 14px;
    background: #fff;
    border-top: 1px solid #E0ECFF;
  }
  .coa-account-form .coa-form-btn {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    height: 36px;
    min-height: 36px;
    padding: 0 12px;
    border-radius: 9px;
    font: 700 13px Inter, system-ui, sans-serif;
    line-height: 1.2;
    cursor: pointer;
    text-decoration: none;
    appearance: none;
    border: 1px solid transparent;
    transition: background .18s ease, border-color .18s ease, color .18s ease, box-shadow .18s ease, transform .18s ease;
  }
  .coa-account-form .coa-form-btn--ghost {
    position: relative;
    background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%);
    border-color: #93C5FD;
    color: #2563EB;
    box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10);
  }
  .coa-account-form .coa-form-btn--ghost::after {
    content: "";
    position: absolute;
    left: -1px;
    right: -1px;
    bottom: -1px;
    height: 9px;
    border-bottom: 4px solid #2563EB;
    border-left: 1.5px solid #2563EB;
    border-right: 1.5px solid #2563EB;
    border-radius: 0 0 10px 10px;
    pointer-events: none;
  }
  .coa-account-form .coa-form-btn--ghost:hover {
    background: #2563EB;
    border-color: #2563EB;
    color: #fff;
  }
  .coa-account-form .coa-form-btn--ghost:hover::after {
    border-bottom-color: #1D4ED8;
    border-left-color: #1D4ED8;
    border-right-color: #1D4ED8;
  }
  .coa-account-form .coa-form-btn--primary {
    background: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%);
    border-color: #1E4B8E;
    color: #fff;
    box-shadow: 0 6px 16px rgba(30, 75, 142, 0.28);
  }
  .coa-account-form .coa-form-btn--primary:hover {
    filter: brightness(1.05);
    transform: translateY(-1px);
    color: #fff;
  }
  @media (max-width: 576px) {
    .coa-account-form .coa-form-grid {
      grid-template-columns: 1fr;
    }
  }
</style>
<script>
(function () {
  var modal = document.getElementById('modalTop');
  if (!modal) return;
  modal.classList.add('coa-account-modal');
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
