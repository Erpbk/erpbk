<!-- BEGIN: Vendor JS-->
<script src="{{ asset('assets/vendor/libs/jquery/jquery.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/popper/popper.js') }}"></script>
<script src="{{ asset('assets/vendor/js/bootstrap.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/node-waves/node-waves.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/perfect-scrollbar/perfect-scrollbar.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/hammer/hammer.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/typeahead-js/typeahead.js') }}"></script>
<script src="{{ asset('assets/vendor/js/menu.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/toastr/toastr.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/block-ui/block-ui.js') }}"></script>
<script src="{{ asset('assets/vendor/libs/select2/select2.js') }}"></script>
<script>
  function formatEmirateId(input) {
    // Save cursor position
    const cursorPosition = input.selectionStart;

    // Remove hyphens and non-digits, then truncate to 15 digits (3+4+7+1)
    let value = input.value.replace(/-/g, '').replace(/\D/g, '').slice(0, 15);

    // Build formatted string with hyphens
    let formatted = '';
    const parts = [3, 4, 7, 1]; // 3 digits, 4 digits, 7 digits, 1 digit
    let currentIndex = 0;

    for (const part of parts) {
      if (value.length > currentIndex) {
        formatted += value.slice(currentIndex, currentIndex + part);
        if (currentIndex + part < 15) formatted += '-'; // Add hyphen only if not the last part
        currentIndex += part;
      }
    }

    // Update input value
    input.value = formatted;

    // Adjust cursor position (account for hyphens)
    const addedHyphens = (formatted.match(/-/g) || []).length;
    const newCursorPosition = Math.min(cursorPosition + addedHyphens, 18); // Cap at maxlength
    input.setSelectionRange(newCursorPosition, newCursorPosition);
  }
</script>
@yield('vendor-script')
<!-- END: Page Vendor JS-->
<!-- BEGIN: Theme JS-->
<script src="{{ asset('assets/js/main.js') }}"></script>
@include('layouts.datatables_js')
<script src="{{ asset('js/custom.js') }}?v={{ @filemtime(public_path('js/custom.js')) ?: '20261007c' }}"></script>
<script src="{{ asset('js/nb-wave-banner.js') }}?v={{ @filemtime(public_path('js/nb-wave-banner.js')) ?: time() }}"></script>
<script src="{{ asset('js/erp-module-chrome.js') }}?v={{ @filemtime(public_path('js/erp-module-chrome.js')) ?: time() }}"></script>
<script src="{{ asset('js/entity-hover-card.js') }}?v={{ @filemtime(public_path('js/entity-hover-card.js')) ?: time() }}"></script>
<script src="{{ asset('js/payment-fields.js') }}?v={{ @filemtime(public_path('js/payment-fields.js')) ?: '20261014-billing' }}"></script>
<script src="{{ asset('js/funds-transfer-fields.js') }}?v={{ @filemtime(public_path('js/funds-transfer-fields.js')) ?: '20261017-trf' }}"></script>
<script src="{{ asset('js/application.js?id=1') }}"></script>
<script>
  window.__rfpDefaultEntity = @json($rfpDefaultEntity ?? null);
  window.__rfpLocks = @json($rfpFieldLocks ?? (object) []);
</script>
<script src="{{ asset('js/field_permission_locks.js') }}?v=2"></script>
<style>
  .rfp-field-locked,
  input[data-rfp-locked="1"],
  select[data-rfp-locked="1"],
  textarea[data-rfp-locked="1"] {
    background-color: var(--bs-secondary-bg, #f5f5f9) !important;
    cursor: not-allowed;
    opacity: 0.85;
  }
</style>
{{-- <script src="{{ asset('js/riderDynamicFileds.js') }}"></script> --}}

<!-- END: Theme JS-->
<!-- Pricing Modal JS-->
@stack('pricing-script')
<!-- END: Pricing Modal JS-->
<!-- BEGIN: Page JS-->
@yield('page-script')
@stack('page-scripts')
@stack('third_party_scripts')
@include('layouts.partials.module_assigned_agreements_actions')
<script src="{{ asset('js/bike-import.js') }}"></script>
<script src="{{ asset('js/bike-export.js') }}"></script>
<!-- END: Page JS-->