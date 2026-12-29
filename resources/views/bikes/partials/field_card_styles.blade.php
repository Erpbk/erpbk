@once
<style id="bike-field-card-styles">
  .bike-form-layout .bike-info-group > .card,
  .bike-info-section .bike-info-group > .card {
    background: #fff;
    border: 1px solid #d8daf0 !important;
    border-radius: 12px !important;
    box-shadow: none !important;
    overflow: hidden;
    margin-bottom: 1rem;
  }

  .bike-form-layout .bike-info-group > .card > .card-header,
  .bike-info-section .bike-info-group > .card > .card-header {
    display: flex !important;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    background-color: #2F5FCF !important;
    background-image: linear-gradient(90deg, #1E4B8E, #2F5FCF 55%, #4A84E8) !important;
    color: #fff !important;
    border: 0 !important;
    border-left: 4px solid #F2A900 !important;
    border-radius: 8px 8px 0 0 !important;
    padding: 10px 14px !important;
    min-height: 42px;
  }

  .bike-form-layout .bike-info-group > .card > .card-header b,
  .bike-info-section .bike-info-group > .card > .card-header b {
    margin: 0 !important;
    color: #fff !important;
    font-size: 15px !important;
    font-weight: 800 !important;
    letter-spacing: 0 !important;
    text-transform: none !important;
  }

  .bike-form-layout .card-body,
  .bike-info-section .bike-info-group > .card > .card-body {
    padding: 0.9rem 1.15rem 1.15rem !important;
  }

  .bike-form-layout .bike-info-fields,
  .bike-info-section .bike-info-fields {
    display: grid !important;
    grid-template-columns: repeat(auto-fill, minmax(210px, 1fr)) !important;
    gap: 14px 16px !important;
    align-items: stretch;
    margin: 0 !important;
  }

  .bike-form-layout .bike-info-field,
  .bike-info-section .bike-info-fields > .bike-info-field,
  .bike-info-section .bike-info-fields > .form-group {
    display: flex;
    flex-direction: column;
    width: auto !important;
    max-width: none !important;
    min-width: 0 !important;
    margin: 0 !important;
    padding: 0 !important;
    flex: none !important;
  }

  .bike-form-layout .bike-info-field.is-full-row,
  .bike-info-section .bike-info-fields > .bike-info-field.is-full-row,
  .bike-info-section .bike-info-fields > .form-group.col-md-12,
  .bike-info-section .bike-info-fields > .form-group.col-12 {
    grid-column: 1 / -1;
  }

  .bike-form-layout .bike-info-field label,
  .bike-info-section .bike-info-field label,
  .bike-info-section .bike-info-fields > .form-group label {
    display: block;
    margin-bottom: 4px !important;
    color: #51627F !important;
    font-size: 11.5px !important;
    font-weight: 600 !important;
    letter-spacing: 0.01em;
  }

  .bike-form-layout .bike-info-field .form-control,
  .bike-form-layout .bike-info-field .form-select,
  .bike-form-layout .bike-info-field .select2-container .select2-selection--single {
    background: #fff !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 7px !important;
    min-height: 38px !important;
    height: auto !important;
    padding: 8px 12px !important;
    color: #0F1E36 !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    box-shadow: none !important;
  }

  .bike-form-layout .bike-info-field textarea.form-control {
    min-height: 84px !important;
  }

  .bike-form-layout .bike-info-field .form-control:focus,
  .bike-form-layout .bike-info-field .form-select:focus {
    border-color: #93C5FD !important;
    border-left-color: #2F5FCF !important;
    box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
  }

  .bike-form-layout .bike-info-field .select2-container {
    width: 100% !important;
  }

  .bike-form-layout .bike-info-field .select2-container .select2-selection--single {
    position: relative !important;
    display: flex !important;
    align-items: center !important;
    padding-right: 58px !important;
  }

  .bike-form-layout .bike-info-field .select2-container .select2-selection--single .select2-selection__rendered {
    padding: 0 !important;
    padding-right: 0 !important;
    line-height: 22px !important;
    color: #0F1E36 !important;
    font-weight: 600 !important;
    flex: 1 1 auto;
    min-width: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
  }

  .bike-form-layout .bike-info-field .select2-container .select2-selection--single .select2-selection__arrow {
    position: absolute !important;
    height: 100% !important;
    top: 0 !important;
    right: 6px !important;
    width: 18px !important;
  }

  .bike-form-layout .select2-container--default .select2-selection--single .select2-selection__clear {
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
    cursor: pointer !important;
    z-index: 2;
  }

  .bike-form-layout .select2-container--default .select2-selection--single .select2-selection__clear::before {
    content: "×";
    color: #1E4B8E !important;
    font-size: 14px !important;
    font-weight: 700 !important;
    line-height: 1 !important;
  }

  .bike-info-section .bike-info-field > p,
  .bike-info-section .bike-info-fields > .form-group > p,
  .bike-info-section .bike-info-field-value {
    display: flex !important;
    align-items: center;
    width: 100% !important;
    min-width: 0 !important;
    min-height: 38px !important;
    margin: 0 !important;
    padding: 8px 12px !important;
    background: #fff !important;
    background-image: none !important;
    border: 1px solid #D5DEEC !important;
    border-left: 3px solid #2F5FCF !important;
    border-radius: 7px !important;
    color: #0F1E36 !important;
    font-size: 13.5px !important;
    font-weight: 600 !important;
    line-height: 1.35;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    box-shadow: none !important;
  }

  .bike-info-section .bike-info-field.is-full-row > p,
  .bike-info-section .bike-info-fields > .form-group.col-md-12 > p {
    white-space: normal;
    align-items: flex-start;
  }

  .bike-form-layout .form-check {
    min-height: 38px;
    display: flex;
    align-items: center;
    gap: 8px;
    margin-top: 22px !important;
  }

  @media (max-width: 575.98px) {
    .bike-form-layout .bike-info-fields,
    .bike-info-section .bike-info-fields {
      grid-template-columns: 1fr !important;
    }
  }
</style>
@endonce
