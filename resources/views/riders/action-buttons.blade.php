<!-- Action Buttons Component -->
@php
$companySlug = request()->route('company_slug');
$isRiderEditPage = request()->routeIs('riders.edit');
$riderModel = $rider ?? $riders ?? null;
$riderPendingDeletion = record_is_pending_deletion($riderModel);
@endphp
@if(!$isRiderEditPage && isset($result))
<div class="card-footer border-top fixed-footer mt-3 rider-profile-actions rider-profile-page-actions">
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

    .rider-profile-actions-grid > .rider-btn {
        flex: 0 0 auto;
        width: auto;
        min-width: 0;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn,
    .rider-profile-actions-grid .rider-btn {
        position: relative !important;
        display: inline-flex !important;
        align-items: center;
        justify-content: center;
        gap: 5px;
        zoom: 0.8;
        height: 31px !important;
        min-height: 31px !important;
        max-height: 31px !important;
        padding: 6px 7px !important;
        border: 1px solid #93C5FD !important;
        border-radius: 10px !important;
        background: linear-gradient(180deg, #FFFFFF 0%, #F2F7FF 100%) !important;
        color: #2563EB !important;
        font-weight: 700 !important;
        font-size: 13.25px !important;
        line-height: 1.2 !important;
        white-space: nowrap;
        text-decoration: none;
        cursor: pointer;
        box-shadow: 0 1px 3px rgba(47, 95, 207, 0.10) !important;
        transition:
            background .2s ease,
            border-color .2s ease,
            color .2s ease,
            box-shadow .2s ease,
            transform .2s cubic-bezier(0.22, 1, 0.36, 1);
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
    .rider-profile-actions-grid .rider-btn:hover {
        background: linear-gradient(90deg, var(--nb-navy) 0%, var(--nb-blue) 55%, var(--nb-blue2) 100%) !important;
        color: #fff !important;
        border-color: #1E4B8E !important;
        box-shadow: 0 6px 16px rgba(30, 75, 142, 0.35) !important;
        transform: translateY(-2px);
    }

    .rider-prof .rider-profile-actions-grid .rider-btn:active,
    .rider-profile-actions-grid .rider-btn:active {
        background: linear-gradient(90deg, var(--nb-navy) 0%, var(--nb-blue) 55%, var(--nb-blue2) 100%) !important;
        color: #fff !important;
        border-color: #1E4B8E !important;
        box-shadow: 0 2px 8px rgba(30, 75, 142, 0.2) !important;
        transform: translateY(0) scale(0.97);
    }

    .rider-prof .rider-profile-actions-grid .rider-btn:hover::after,
    .rider-profile-actions-grid .rider-btn:hover::after,
    .rider-prof .rider-profile-actions-grid .rider-btn:active::after,
    .rider-profile-actions-grid .rider-btn:active::after {
        border-bottom-color: #1E3A8A;
        border-left-color: #1E3A8A;
        border-right-color: #1E3A8A;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn i,
    .rider-profile-actions-grid .rider-btn i,
    .rider-prof .rider-profile-actions-grid .rider-btn i::before,
    .rider-profile-actions-grid .rider-btn i::before {
        font-size: 15px;
        width: 15px;
        height: 15px;
        margin: 0;
        line-height: 1;
        color: #2563EB !important;
    }

    .rider-prof .rider-profile-actions-grid .rider-btn:hover i,
    .rider-profile-actions-grid .rider-btn:hover i,
    .rider-prof .rider-profile-actions-grid .rider-btn:hover i::before,
    .rider-profile-actions-grid .rider-btn:hover i::before {
        color: #fff !important;
    }
</style>
@endif
