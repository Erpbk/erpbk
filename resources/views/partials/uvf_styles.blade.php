{{-- Shared Universal Voucher Form (UVF) styles — matches Payment Voucher / Advance Loan chrome --}}
<style>
    .uvf-form,
    .rider-payment-form {
        --rpf-blue: #1e4b8f;
        --rpf-blue-soft: #3a6db5;
        --rpf-blue-mid: #2F5FCF;
        --rpf-blue-light: #4A84E8;
        --rpf-gold: #F2A900;
        --rpf-header-grad: linear-gradient(90deg, #1E4B8E 0%, #2F5FCF 55%, #4A84E8 100%);
        --rpf-border: #c5d4eb;
        --rpf-bg: #f4f7fc;
        padding: 0.25rem 0.15rem 0.5rem;
    }

    .rpf-header {
        margin-bottom: 1.1rem;
    }

    .rpf-title {
        margin: 0;
        font-size: 1.35rem;
        font-weight: 700;
        color: var(--rpf-blue);
        letter-spacing: -0.01em;
    }

    .rpf-subtitle {
        margin: 0.15rem 0 0;
        font-size: 0.9rem;
        color: var(--rpf-blue-soft);
    }

    .rpf-label {
        display: block;
        font-weight: 700;
        font-size: 11px;
        color: #51627F;
        margin-bottom: 4px;
        letter-spacing: 0.01em;
    }

    .rpf-label .text-danger {
        font-weight: 700;
    }

    /* Clean white inputs — soft border, consistent height */
    .uvf-form .form-control.rpf-input,
    .rider-payment-form .form-control.rpf-input,
    .uvf-form textarea.rpf-input,
    .rider-payment-form textarea.rpf-input,
    .uvf-form select.rpf-input,
    .rider-payment-form select.rpf-input,
    .uvf-form .rpf-input.form-control,
    .rider-payment-form .rpf-input.form-control {
        background: #ffffff !important;
        border: 1px solid #D5DEEC !important;
        border-left: 3px solid #2F5FCF !important;
        border-radius: 8px !important;
        min-height: 38px;
        height: 38px;
        padding: 7px 12px !important;
        font-size: 13px;
        font-weight: 600;
        color: #0F1E36;
        box-shadow: none !important;
        transition: border-color 0.15s ease, box-shadow 0.15s ease;
    }

    .uvf-form textarea.rpf-input,
    .rider-payment-form textarea.rpf-input {
        height: auto !important;
        min-height: 88px;
        line-height: 1.45;
        resize: vertical;
    }

    .uvf-form .form-control.rpf-input::placeholder,
    .rider-payment-form .form-control.rpf-input::placeholder,
    .uvf-form textarea.rpf-input::placeholder,
    .rider-payment-form textarea.rpf-input::placeholder {
        color: #9ca3af;
        opacity: 1;
    }

    .uvf-form .form-control.rpf-input:focus,
    .rider-payment-form .form-control.rpf-input:focus,
    .uvf-form textarea.rpf-input:focus,
    .rider-payment-form textarea.rpf-input:focus,
    .uvf-form select.rpf-input:focus,
    .rider-payment-form select.rpf-input:focus {
        border-color: #93C5FD !important;
        border-left-color: #2F5FCF !important;
        box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
        outline: none;
        background: #fff !important;
    }

    .uvf-form .form-control.rpf-input:disabled,
    .uvf-form .form-control.rpf-input[readonly],
    .rider-payment-form .form-control.rpf-input:disabled,
    .rider-payment-form .form-control.rpf-input[readonly],
    .uvf-form .form-control.rpf-input.bg-light,
    .rider-payment-form .form-control.rpf-input.bg-light {
        background: #f9fafb !important;
        color: #374151;
        cursor: default;
    }

    /* Select2 matches native inputs */
    .uvf-form .select2-container--default .select2-selection--single,
    .rider-payment-form .select2-container--default .select2-selection--single {
        background: #ffffff !important;
        border: 1px solid #D5DEEC !important;
        border-left: 3px solid #2F5FCF !important;
        border-radius: 8px !important;
        min-height: 38px !important;
        height: 38px !important;
        box-shadow: none !important;
    }

    .uvf-form .select2-container--default .select2-selection--single .select2-selection__rendered,
    .rider-payment-form .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 36px !important;
        padding-left: 10px !important;
        padding-right: 2rem !important;
        color: #0F1E36 !important;
        font-size: 13px;
        font-weight: 600;
    }

    .uvf-form .select2-container--default .select2-selection--single .select2-selection__placeholder,
    .rider-payment-form .select2-container--default .select2-selection--single .select2-selection__placeholder {
        color: #9ca3af !important;
    }

    .uvf-form .select2-container--default .select2-selection--single .select2-selection__arrow,
    .rider-payment-form .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 36px !important;
        right: 6px !important;
    }

    .uvf-form .select2-container--default.select2-container--focus .select2-selection--single,
    .uvf-form .select2-container--default.select2-container--open .select2-selection--single,
    .rider-payment-form .select2-container--default.select2-container--focus .select2-selection--single,
    .rider-payment-form .select2-container--default.select2-container--open .select2-selection--single {
        border-color: #93C5FD !important;
        border-left-color: #2F5FCF !important;
        box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
    }

    .uvf-form .select2-container,
    .rider-payment-form .select2-container {
        width: 100% !important;
    }

    .rpf-payee-box {
        border: 1px solid #d1d5db;
        border-radius: 0.45rem;
        padding: 0.55rem 0.85rem;
        background: #fff;
        min-height: 42px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .rpf-payee-name {
        font-weight: 600;
        color: #1f2937;
        line-height: 1.25;
        white-space: normal;
        overflow-wrap: anywhere;
        word-break: break-word;
    }

    .rpf-payee-id {
        font-size: 0.78rem;
        color: #6b7280;
        margin-top: 0.1rem;
    }

    .rpf-amount-group {
        flex-wrap: nowrap;
    }

    .rpf-amount-group .input-group-text {
        background: #f3f6fb !important;
        border: 1px solid #D5DEEC !important;
        border-left: 3px solid #2F5FCF !important;
        border-right: 0 !important;
        color: var(--rpf-blue) !important;
        font-weight: 700;
        font-size: 0.82rem;
        border-radius: 8px 0 0 8px !important;
        min-height: 38px;
        padding: 7px 12px;
    }

    .rpf-amount-group .form-control.rpf-input,
    .rpf-amount-group .form-control {
        border: 1px solid #D5DEEC !important;
        border-left: 1px solid #D5DEEC !important;
        border-radius: 0 8px 8px 0 !important;
        background: #fff !important;
        min-height: 38px;
        height: 38px;
    }

    .rpf-amount-group:focus-within .input-group-text,
    .rpf-amount-group:focus-within .form-control {
        border-color: #93C5FD !important;
    }

    .rpf-amount-group:focus-within .input-group-text {
        border-left-color: #2F5FCF !important;
        box-shadow: none;
    }

    .rpf-amount-group:focus-within .form-control {
        box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
    }

    .rpf-balance-meta {
        margin-top: 0.35rem;
        display: flex;
        flex-direction: column;
        gap: 0.15rem;
    }

    .rpf-balance-due,
    .rpf-ledger-due {
        font-size: 0.82rem;
        font-weight: 600;
    }

    .rpf-balance-due.is-positive,
    .rpf-balance-due.text-success {
        color: #16a34a;
    }

    .rpf-balance-due.is-negative,
    .rpf-balance-due.text-danger {
        color: #dc2626;
    }

    .rpf-ledger-due {
        color: #1e4b8f;
    }

    .rpf-attach-box {
        border: 1.5px dashed #7aa2d8;
        border-radius: 0.6rem;
        background: #eef4fb;
        padding: 1rem 0.85rem;
        height: 100%;
        min-height: 220px;
        display: flex;
        flex-direction: column;
        justify-content: center;
    }

    .rpf-attach-box .document-scan-dropzone {
        background: transparent;
        border: none;
        min-height: 72px;
    }

    .rpf-attach-box .document-scan-dropzone-icon {
        color: var(--rpf-blue-soft);
        font-size: 1.75rem;
    }

    .rpf-attach-box .document-scan-dropzone-text {
        color: var(--rpf-blue);
        font-weight: 600;
    }

    .rpf-attach-box .document-scan-dropzone-actions {
        display: flex;
        flex-direction: column;
        gap: 0.45rem;
    }

    .rpf-attach-box .document-scan-dropzone-actions .btn {
        border-color: var(--rpf-blue-soft);
        color: var(--rpf-blue);
        background: #fff;
    }

    .rpf-attach-hint {
        margin-top: 0.55rem;
        text-align: center;
        font-size: 0.75rem;
        color: #6b7280;
    }

    /* Journal-style section title (plain text, not a wave bar) */
    .rpf-section {
        margin-top: 1.15rem;
        margin-bottom: 0;
        padding: 0;
        background: transparent;
        border: none;
        box-shadow: none;
        overflow: visible;
    }
    .rpf-section.rpf-section--first,
    .rpf-section.mt-0 {
        margin-top: 0;
    }
    .rpf-section-title {
        display: block;
        margin: 0 0 0.65rem;
        padding: 0;
        font-size: 0.95rem;
        font-weight: 800;
        letter-spacing: 0.01em;
        line-height: 1.3;
        text-transform: none;
        color: var(--rpf-blue) !important;
        background: none !important;
        background-image: none !important;
        border: 0 !important;
        border-left: 0 !important;
        border-radius: 0;
        box-shadow: none;
    }
    .rpf-section-title::after {
        display: none !important;
        content: none !important;
    }
    .rpf-section-body {
        padding: 0;
    }
    .rpf-section-body.rpf-section-body--flush {
        padding: 0;
    }
    .rpf-section-body.rpf-section-body--flush .rpf-invoice-scroll {
        border: 1px solid var(--rpf-border);
        border-radius: 0.45rem;
        max-height: 320px;
    }
    .rpf-section-body.rpf-section-body--flush .rpf-table-footer {
        padding: 0.65rem 0.25rem 0;
    }

    .rpf-summary.h-100 {
        display: flex;
        flex-direction: column;
    }

    .rpf-summary.h-100 .rpf-summary-total {
        margin-top: auto;
    }

    .rpf-adj-stack {
        display: flex;
        flex-direction: column;
        gap: 12px;
        width: 100%;
    }

    .rpf-inv-tbl-wrap {
        width: 100%;
        border: 1px solid #c5d8f0;
        border-radius: 6px;
        overflow: hidden;
        background: #fff;
    }

    .rpf-inv-items-table {
        width: 100%;
        border-collapse: collapse;
        margin: 0;
        color: #0f172a;
    }

    .rpf-inv-items-table th,
    .rpf-inv-items-table td {
        border: 1px solid #e2e8f0;
        padding: 8px 10px;
        font-size: 12px;
        vertical-align: middle;
    }

    .rpf-inv-sec-header {
        background-color: var(--rpf-blue-mid) !important;
        background-image: var(--rpf-header-grad) !important;
        color: #ffffff !important;
        font-weight: 800;
        text-align: left;
        font-size: 12px;
        letter-spacing: 0.06em;
        text-transform: uppercase;
        border-color: transparent !important;
    }

    .rpf-inv-accent-total td {
        background: #eef4fc !important;
        color: #0f172a !important;
        font-weight: 700;
        text-align: left;
    }

    .rpf-inv-items-table tbody td:first-child,
    .rpf-inv-accent-total td:first-child {
        text-align: left;
        width: 70%;
    }

    .rpf-inv-num,
    .rpf-inv-items-table tbody td:last-child,
    .rpf-inv-accent-total td:last-child {
        text-align: right !important;
        font-weight: 600;
        width: 30%;
        white-space: nowrap;
    }

    .rpf-inv-accent-total td {
        font-size: 13px;
        padding: 8px 10px;
    }

    .rpf-adj-empty {
        text-align: center !important;
        color: #6b7280;
        font-weight: 500 !important;
    }

    .rpf-adj-payable {
        font-size: 0.9rem;
        color: var(--rpf-blue);
        font-weight: 600;
        padding: 0.15rem 0.1rem 0;
    }

    .rpf-adj-payable .rpf-breakdown-month:not(:empty)::before {
        content: '·';
        margin: 0 0.35rem;
    }

    .rpf-invoice-scroll {
        max-height: 280px;
        overflow-y: auto;
        border: 1px solid var(--rpf-border);
        border-radius: 0.4rem;
    }

    .rpf-invoice-table {
        margin-bottom: 0;
        font-size: 0.88rem;
        table-layout: fixed;
        width: 100%;
    }

    .rpf-invoice-table thead th,
    #modalTop .rpf-invoice-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #e8eef8 !important;
        background-image: none !important;
        color: var(--rpf-blue) !important;
        font-size: 10.5px !important;
        letter-spacing: 0.03em;
        font-weight: 800;
        text-transform: uppercase;
        border-color: var(--rpf-border) !important;
        white-space: normal !important;
        line-height: 1.25;
        overflow-wrap: break-word;
        word-break: normal;
        padding: 8px 6px !important;
    }

    .rpf-invoice-table thead th input[type="checkbox"] {
        accent-color: var(--rpf-blue-mid);
    }

    .rpf-invoice-table td,
    #modalTop .rpf-invoice-table tbody td {
        vertical-align: middle;
        border-color: #dde5f2;
        padding: 7px 6px !important;
    }

    .rpf-invoice-table td.rpf-party-cell,
    .rpf-invoice-table .rpf-party-cell {
        white-space: normal !important;
        overflow-wrap: break-word;
        word-break: normal;
        line-height: 1.35;
        text-align: left !important;
    }

    .rpf-invoice-table tfoot th {
        background: #f8fafc !important;
        background-image: none !important;
        color: var(--rpf-blue) !important;
        font-weight: 800;
        border-color: var(--rpf-border) !important;
        vertical-align: middle;
    }

    .rpf-line-amount,
    .rpf-invoice-table .payment-amount,
    .uvf-form .rpf-invoice-table .payment-amount.rpf-input,
    .rider-payment-form .rpf-invoice-table .payment-amount.rpf-input {
        width: 100%;
        max-width: 100%;
        min-width: 0;
        margin-left: auto;
        text-align: right;
        box-sizing: border-box;
        background: #fff !important;
        border: 1px solid #d1d5db !important;
        border-radius: 0.45rem !important;
        min-height: 34px;
        height: 34px;
        padding: 4px 6px !important;
        font-size: 12px;
        box-shadow: none !important;
        -moz-appearance: textfield;
    }

    .rpf-invoice-table .payment-amount::-webkit-outer-spin-button,
    .rpf-invoice-table .payment-amount::-webkit-inner-spin-button {
        -webkit-appearance: none;
        margin: 0;
    }

    .rpf-line-amount:focus,
    .rpf-invoice-table .payment-amount:focus {
        border-color: #93b4e8 !important;
        box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
    }

    .rpf-line-amount:disabled,
    .rpf-invoice-table .payment-amount:disabled {
        background: #f9fafb !important;
        color: #9ca3af;
    }

    .rpf-table-footer {
        text-align: right;
        padding: 0.65rem 0.25rem 0;
        color: #374151;
        font-size: 0.9rem;
    }

    .rpf-summary {
        background: #fff;
        border: 1px solid var(--rpf-border);
        border-radius: 0.45rem;
        padding: 0.85rem 1rem 0;
        overflow: hidden;
    }

    .rpf-summary-row {
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 0.75rem;
        padding: 0.35rem 0;
        font-size: 0.9rem;
        color: #374151;
    }

    .rpf-summary-charges {
        padding-bottom: 0.65rem;
    }

    .rpf-charges-group {
        max-width: 160px;
    }

    .rpf-charges-group .input-group-text {
        background: #f3f6fb !important;
        border: 1px solid #d1d5db !important;
        border-right: 0 !important;
        color: var(--rpf-blue) !important;
        border-radius: 0.45rem 0 0 0.45rem !important;
        font-weight: 700;
        font-size: 0.78rem;
    }

    .rpf-charges-group .form-control {
        background: #fff !important;
        border: 1px solid #d1d5db !important;
        border-radius: 0 0.45rem 0.45rem 0 !important;
        min-height: 36px;
        box-shadow: none !important;
    }

    .rpf-charges-group .form-control:focus {
        border-color: #93b4e8 !important;
        box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12) !important;
    }

    .rpf-summary-total {
        margin: 0 -1rem;
        padding: 0.75rem 1rem;
        background: #e7effa !important;
        background-image: none !important;
        color: var(--rpf-blue) !important;
        font-weight: 800;
        font-size: 0.95rem;
        text-align: right;
    }

    .uvf-form .form-group,
    .rider-payment-form .form-group {
        margin-bottom: 0;
    }

    .uvf-lines-table {
        width: 100%;
        margin-bottom: 0;
        font-size: 0.88rem;
    }

    .uvf-lines-table thead th {
        background: #e8eef8;
        color: var(--rpf-blue);
        font-size: 0.72rem;
        letter-spacing: 0.03em;
        font-weight: 700;
        border-color: var(--rpf-border);
        white-space: nowrap;
    }

    .uvf-lines-table td {
        vertical-align: middle;
        border-color: #dde5f2;
        padding: 0.5rem 0.4rem;
    }

    .rpf-actions {
        display: flex;
        justify-content: flex-end;
        gap: 0.6rem;
        padding: 0.75rem 1rem 0.25rem;
        border-top: 1px solid #d7e2f2;
        margin-top: 0.75rem;
    }

    .rpf-actions .btn-outline-primary {
        border-color: #3a6db5;
        color: #1e4b8f;
        background: #fff;
        min-width: 96px;
    }

    .rpf-save-btn {
        background: #1e4b8f !important;
        border-color: #1e4b8f !important;
        min-width: 130px;
        font-weight: 600;
    }

    #modalTop:has(.rider-payment-form) .modal-dialog,
    #modalTop:has(.rider-payment-form) .modal-dialog.modal-xl,
    #modalTop:has(.uvf-form) .modal-dialog.modal-xl {
        max-width: min(1100px, calc(100vw - 32px)) !important;
        width: min(1100px, calc(100vw - 32px));
    }

    @media (max-width: 991.98px) {
        .rpf-attach-box {
            min-height: 180px;
            margin-top: 0.5rem;
        }

        .rpf-line-amount {
            width: 100%;
        }
    }
</style>
