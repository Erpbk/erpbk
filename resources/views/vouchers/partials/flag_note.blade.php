@php
    $flagVoucher = $flagVoucher ?? ($voucher ?? null);
    $flagNote = trim((string) ($flagVoucher->flag_note ?? ''));
    $unflagNote = trim((string) ($flagVoucher->unflag_note ?? ''));
    $isFlagged = !empty($flagVoucher->is_flagged);
    $showBanner = !empty($flagVoucher)
        && empty($deleteRequestPreview)
        && !request()->boolean('print')
        && (
            ($isFlagged && $flagNote !== '')
            || $unflagNote !== ''
        );
@endphp
@if($showBanner)
<div class="alert alert-warning d-flex align-items-start gap-2 mb-3 py-2 px-3 no-print" style="border-left:4px solid #dc2626;background:#fef2f2;border-color:#fecaca;border-radius:6px;">
    <span style="font-size:16px;line-height:1.4;">🚩</span>
    <div class="flex-grow-1">
        @if($flagNote !== '')
        <div @class(['mb-2' => $unflagNote !== ''])>
            <strong class="d-block mb-0" style="font-size:12px;color:#991b1b;text-transform:uppercase;letter-spacing:0.03em;">Flag Note</strong>
            <span style="font-size:13px;color:#1e293b;">{{ $flagNote }}</span>
        </div>
        @endif
        @if($unflagNote !== '')
        <div>
            <strong class="d-block mb-0" style="font-size:12px;color:#991b1b;text-transform:uppercase;letter-spacing:0.03em;">Unflag Note</strong>
            <span style="font-size:13px;color:#1e293b;">{{ $unflagNote }}</span>
        </div>
        @endif
    </div>
</div>
@endif
