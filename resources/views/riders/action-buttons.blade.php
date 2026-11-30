<!-- Action Buttons Component -->
@php
$companySlug = request()->route('company_slug');
$isRiderEditPage = request()->routeIs('riders.edit');
$riderModel = $rider ?? $riders ?? null;
$riderPendingDeletion = record_is_pending_deletion($riderModel);

// Rider voucher dropdown on profile — per-type create permissions.
$riderVoucherCodes = ['PAY', 'COD', 'PN', 'INC', 'VC', 'AL'];
$activeVoucherTypes = \App\Models\VoucherType::activeCodeLabelMapForModule('riders');
$profileVoucherTypes = [];
foreach ($riderVoucherCodes as $code) {
if (isset($activeVoucherTypes[$code])) {
$profileVoucherTypes[$code] = $activeVoucherTypes[$code];
}
}
$visibleProfileVoucherTypes = [];
foreach ($profileVoucherTypes as $code => $label) {
if (\App\Support\RiderVoucherPermissions::can($code, 'create')) {
$visibleProfileVoucherTypes[$code] = $label;
}
}
@endphp
@if(!$isRiderEditPage && isset($result))
<div class="card-footer border-top fixed-footer mt-3 rider-profile-actions">
    <div class="rider-profile-actions-grid">
        @if($riderPendingDeletion)
        @include('delete_requests._pending_badge', ['model' => $riderModel])
        <span class="text-muted small">This record is locked pending delete approval.</span>
        @else
        @can('riders_rider_edit')
        <a href="{{ route('riders.edit', ['company_slug' => $companySlug, 'rider' => $result['id']]) }}" class="rider-btn">
            <i class="ti ti-pencil"></i>Edit
        </a>
        @endcan
        @can('email_create')
        <a href="javascript:void(0);" data-action="{{ route('rider.sendemail', ['company_slug' => $companySlug, 'id' => $result['id']]) }}" data-size="md"
            data-title="{{ $result['name'] . ' (' . $result['rider_id'] . ')' }}"
            class="rider-btn show-modal">
            <i class="ti ti-mail"></i>Email
        </a>
        @endcan
        @can('riders_timeline_create')
        <a href="javascript:void(0);" data-action="{{ route('rider.job_status', ['company_slug' => $companySlug, 'id' => $result['id']]) }}" data-size="md" data-title="Add Timeline" class="rider-btn show-modal">
            <i class="ti ti-timeline"></i>Timeline
        </a>
        @endcan
        @if(!empty($visibleProfileVoucherTypes))
        <div class="action-dropdown-container rider-profile-voucher-dropdown">
            <button type="button" class="rider-btn" id="riderProfileVoucherBtn">
                <i class="ti ti-file-invoice"></i>Vouchers
                <i class="ti ti-chevron-up"></i>
            </button>
            <div class="action-dropdown-menu" id="riderProfileVoucherDropdown">
                @foreach($visibleProfileVoucherTypes as $code => $label)
                @php
                $isPaymentVoucher = $code === 'PAY';
                $itemAction = $isPaymentVoucher
                ? route('payments.create', array_filter([
                'invoice_type' => 'rider',
                'rider_id' => $result['id'],
                'company_slug' => $companySlug,
                ]))
                : route('riders.voucher.create', array_filter([
                'type' => $code,
                'rider_id' => $result['id'],
                'company_slug' => $companySlug,
                ]));
                $itemTitle = $isPaymentVoucher ? 'Record Rider Payment' : $label;
                $itemDesc = match ($code) {
                'PAY' => 'Record payment against an unpaid rider invoice',
                'COD' => 'Record a COD entry for this rider',
                'PN' => 'Record a penalty entry for this rider',
                'INC' => 'Record an incentive entry for this rider',
                'VC' => 'Record vendor charges for this rider',
                'AL' => 'Record an advance loan for this rider',
                default => 'Open ' . $label . ' voucher form',
                };
                @endphp
                <a class="action-dropdown-item show-modal" href="javascript:void(0);"
                    data-size="xl"
                    data-title="{{ $itemTitle }}"
                    data-action="{{ $itemAction }}">
                    <i class="ti ti-file-invoice"></i>
                    <div>
                        <div class="action-dropdown-item-text">{{ $label }}</div>
                        <div class="action-dropdown-item-desc">{{ $itemDesc }}</div>
                    </div>
                </a>
                @endforeach
            </div>
        </div>
        @endif
        @endif
    </div>
</div>
<style>
    .rider-profile-actions {
        padding: 0.65rem 0.75rem !important;
    }

    .rider-profile-actions-grid {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        align-items: center;
        justify-content: flex-end;
        width: 100%;
        max-width: 100%;
        margin-left: auto;
    }

    .rider-profile-actions-grid > .rider-btn,
    .rider-profile-actions-grid > .rider-profile-voucher-dropdown {
        flex: 0 0 auto;
        width: auto;
        min-width: 0;
    }

    /* Same Upload blue chip style */
    .rider-prof .rider-profile-actions-grid .rider-btn,
    .rider-profile-actions-grid .rider-btn {
        position: relative !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 5px;
        height: auto !important;
        min-height: 0 !important;
        padding: 7px 12px !important;
        border: 1px solid #93C5FD !important;
        border-radius: 9px !important;
        background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
        color: #2563EB !important;
        font-weight: 700 !important;
        font-size: 13.5px !important;
        white-space: nowrap;
        text-decoration: none;
        line-height: 1.25;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
        transition: background .15s ease, border-color .15s ease, color .15s ease;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn::after,
    .rider-profile-actions-grid .rider-btn::after {
        content: "" !important;
        display: block !important;
        position: absolute;
        left: -1px;
        right: -1px;
        bottom: -1px;
        height: 9px;
        border: 0;
        border-bottom: 4px solid #2563EB;
        border-left: 1.5px solid #2563EB;
        border-right: 1.5px solid #2563EB;
        border-radius: 0 0 10px 10px;
        pointer-events: none;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn:hover,
    .rider-profile-actions-grid .rider-btn:hover,
    .rider-prof .rider-profile-actions-grid .rider-btn.open,
    .rider-profile-actions-grid .rider-btn.open,
    .rider-prof .rider-profile-actions-grid .rider-btn:active,
    .rider-profile-actions-grid .rider-btn:active {
        background: #2563EB !important;
        color: #fff !important;
        border-color: #2563EB !important;
        box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
        transform: none;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn:hover::after,
    .rider-profile-actions-grid .rider-btn:hover::after,
    .rider-prof .rider-profile-actions-grid .rider-btn.open::after,
    .rider-profile-actions-grid .rider-btn.open::after {
        border-bottom-color: #1D4ED8;
        border-left-color: #1D4ED8;
        border-right-color: #1D4ED8;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn i,
    .rider-profile-actions-grid .rider-btn i,
    .rider-prof .rider-profile-actions-grid .rider-btn i::before,
    .rider-profile-actions-grid .rider-btn i::before {
        font-size: 15px;
        margin: 0;
        line-height: 1;
        color: #2563EB !important;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn:hover i,
    .rider-profile-actions-grid .rider-btn:hover i,
    .rider-prof .rider-profile-actions-grid .rider-btn:hover i::before,
    .rider-profile-actions-grid .rider-btn:hover i::before,
    .rider-prof .rider-profile-actions-grid .rider-btn.open i,
    .rider-profile-actions-grid .rider-btn.open i,
    .rider-prof .rider-profile-actions-grid .rider-btn.open i::before,
    .rider-profile-actions-grid .rider-btn.open i::before {
        color: #fff !important;
    }

    /* Keep menu above page cards; fixed positioning avoids footer overflow clipping */
    .rider-profile-voucher-dropdown .action-dropdown-menu {
        position: fixed;
        top: auto;
        left: auto;
        right: auto;
        bottom: auto;
        margin: 0;
        z-index: 2000;
        transform: none;
        max-height: min(70vh, 420px);
        overflow-y: auto;
    }

    .rider-profile-voucher-dropdown .action-dropdown-menu.show {
        opacity: 1;
        visibility: visible;
        transform: none;
    }

    .fixed-footer.voucher-dropdown-open {
        overflow: visible;
        z-index: 2000;
    }
</style>
<script>
    (function() {
        function bindRiderProfileVoucherDropdown() {
            if (typeof jQuery === 'undefined') {
                setTimeout(bindRiderProfileVoucherDropdown, 50);
                return;
            }
            var $ = jQuery;
            var $btn = $('#riderProfileVoucherBtn');
            var $menu = $('#riderProfileVoucherDropdown');
            var $container = $btn.closest('.rider-profile-voucher-dropdown');
            var $footer = $btn.closest('.fixed-footer');

            function closeMenu() {
                $menu.removeClass('show').css({
                    top: '',
                    left: '',
                    bottom: '',
                    right: '',
                    position: '',
                    zIndex: ''
                });
                if ($container.length && $menu.parent()[0] !== $container[0]) {
                    $container.append($menu);
                }
                $btn.removeClass('open');
                $footer.removeClass('voucher-dropdown-open');
            }

            function positionMenu() {
                if (!$btn.length || !$menu.length) return;
                var rect = $btn[0].getBoundingClientRect();
                var gap = 8;
                var menuWidth = Math.max($menu.outerWidth() || 280, 280);
                var left = rect.left;
                if (left + menuWidth > window.innerWidth - 12) {
                    left = Math.max(12, rect.right - menuWidth);
                }
                $menu.css({
                    position: 'fixed',
                    top: 'auto',
                    bottom: (window.innerHeight - rect.top + gap) + 'px',
                    left: left + 'px',
                    right: 'auto',
                    zIndex: 5000,
                    minWidth: Math.max(rect.width, 280) + 'px'
                });
            }

            function openMenu() {
                // Move to body so footer overflow / card stacking cannot hide it
                if ($menu.parent()[0] !== document.body) {
                    $('body').append($menu);
                }
                $footer.addClass('voucher-dropdown-open');
                $menu.addClass('show');
                $btn.addClass('open');
                positionMenu();
            }

            $(document).off('click.riderProfileVoucher', '#riderProfileVoucherBtn')
                .on('click.riderProfileVoucher', '#riderProfileVoucherBtn', function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    if ($menu.hasClass('show')) {
                        closeMenu();
                    } else {
                        openMenu();
                    }
                });
            $(document).off('click.riderProfileVoucherOutside')
                .on('click.riderProfileVoucherOutside', function(e) {
                    if (!$(e.target).closest('#riderProfileVoucherBtn, #riderProfileVoucherDropdown').length) {
                        closeMenu();
                    }
                });
            $(document).off('click.riderProfileVoucherItem', '#riderProfileVoucherDropdown .show-modal')
                .on('click.riderProfileVoucherItem', '#riderProfileVoucherDropdown .show-modal', function() {
                    closeMenu();
                });
            $(window).off('resize.riderProfileVoucher scroll.riderProfileVoucher')
                .on('resize.riderProfileVoucher scroll.riderProfileVoucher', function() {
                    if ($menu.hasClass('show')) {
                        positionMenu();
                    }
                });
        }
        bindRiderProfileVoucherDropdown();
    })();
</script>
@endif