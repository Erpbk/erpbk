@extends('layouts.app')

@section('title','License Expenses')

@push('third_party_stylesheets')
<link rel="stylesheet" href="{{ asset('css/riders-styles.css') }}">
@endpush

@section('content')
<section class="content-header">
    <div class="container-fluid">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
            <h3 class="mb-0">License Expense Accounts</h3>
            @can('license_expense_create')
                <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#createaccount">
                    <i class="fa fa-plus me-1"></i> Create Expense Account
                </button>
            @endcan
        </div>
    </div>
</section>

<div class="content mt-3">
    @include('flash::message')

    @if(isset($LicenseStatuses) && $LicenseStatuses->isNotEmpty())
    <div class="fleet-supervisor-section mb-3">
        <div class="fleet-supervisor-accordion expanded" id="LicenseStatusSliderAccordion">
            <div class="fleet-supervisor-slider-container license-account-slider">
                <div class="slider-controls">
                    <button class="slider-btn prev-btn" id="licensePrevBtn" type="button" aria-label="Previous">
                        <i class="ti ti-chevron-left"></i>
                    </button>
                    <div class="slider-indicators" id="licenseSliderIndicators"></div>
                    <button class="slider-btn next-btn" id="licenseNextBtn" type="button" aria-label="Next">
                        <i class="ti ti-chevron-right"></i>
                    </button>
                </div>
                <div class="fleet-supervisor-cards slider-track" id="licenseSliderTrack">
                    @php $licenseSlideIndex = 0; @endphp
                    @foreach($LicenseStatuses as $vs)
                    <div class="fleet-supervisor-card @if((int)request('license_status_id') === (int)$vs->id) active filtered @endif"
                        data-slide="{{ $licenseSlideIndex++ }}"
                        onclick="filterByLicenseStatus('{{ $vs->id }}')">
                        <h3 class="fleet-supervisor-name">{{ $vs->name }}</h3>
                        @if(isset($vs->description) && trim((string) $vs->description) !== '')
                        <div class="small text-muted mb-1 text-truncate" title="{{ $vs->description }}">{{ \Illuminate\Support\Str::limit($vs->description, 42) }}</div>
                        @endif
                        <div class="fleet-supervisor-stats">
                            <div class="fleet-stat active @if((int)request('license_status_id') === (int)$vs->id && request('payment_status') === 'paid') active-selected @endif"
                                onclick="event.stopPropagation(); filterByLicenseStatusPayment('{{ $vs->id }}', 'paid')">
                                <i class="fleet-stat-icon ti ti-circle-check"></i>
                                <span class="fleet-stat-label">Paid</span>
                                <span class="fleet-stat-value">{{ $LicenseStatusSliderCounts[$vs->id]['paid'] ?? 0 }}</span>
                            </div>
                            <div class="fleet-stat inactive @if((int)request('license_status_id') === (int)$vs->id && request('payment_status') === 'unpaid') active-selected @endif"
                                onclick="event.stopPropagation(); filterByLicenseStatusPayment('{{ $vs->id }}', 'unpaid')">
                                <i class="fleet-stat-icon ti ti-alert-circle"></i>
                                <span class="fleet-stat-label">Unpaid</span>
                                <span class="fleet-stat-value">{{ $LicenseStatusSliderCounts[$vs->id]['unpaid'] ?? 0 }}</span>
                            </div>
                        </div>
                    </div>
                    @endforeach
                </div>
            </div>
        </div>
    </div>
    @endif

    <div class="modal modal-default filtetmodal fade" id="searchModal" tabindex="-1" data-bs-backdrop="static" role="dialog" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-slide-top modal-full-top">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title">Filter Accounts</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="searchTopbody">
                    <form id="filterForm" action="{{ route('LicenseExpense.index') }}" method="GET">
                        @if(request()->filled('license_status_id'))
                        <input type="hidden" name="license_status_id" value="{{ request('license_status_id') }}">
                        @endif
                        <div class="row">
                            <div class="form-group col-md-6">
                                <label for="quick_search">Quick Search</label>
                                <input type="text" name="quick_search" id="quick_search" class="form-control" placeholder="Rider ID, name, person code" value="{{ request('quick_search') }}">
                            </div>
                            <div class="form-group col-md-6">
                                <label for="name">Account Name</label>
                                <input type="text" name="name" id="name" class="form-control" placeholder="Filter By Account Name" value="{{ request('name') }}">
                            </div>
                            <div class="form-group col-md-12">
                                <label for="payment_status">Payment Status</label>
                                <select class="form-control" name="payment_status" id="payment_status">
                                    <option value="">All</option>
                                    <option value="paid" {{ request('payment_status') === 'paid' ? 'selected' : '' }}>Paid</option>
                                    <option value="unpaid" {{ request('payment_status') === 'unpaid' ? 'selected' : '' }}>Unpaid</option>
                                </select>
                            </div>
                            <div class="col-md-12 form-group text-center">
                                <button type="submit" class="btn btn-primary pull-right mt-3"><i class="fa fa-filter mx-2"></i> Filter Data</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div></div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                @if(request()->filled('license_status_id') || request()->filled('payment_status'))
                @php
                $clearQueryHeader = request()->query();
                unset($clearQueryHeader['license_status_id'], $clearQueryHeader['payment_status'], $clearQueryHeader['page']);
                @endphp
                <a href="{{ route('LicenseExpense.index', $clearQueryHeader) }}" class="btn btn-outline-secondary btn-sm">Clear status filters</a>
                @endif
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#searchModal">
                    <i class="fa fa-search"></i> Filter Accounts
                </button>
            </div>
        </div>
        <div class="card-body table-responsive px-2 py-0" id="table-data">
            @include('license_expenses.account_table', [
                'data' => $data,
                'nextUnpaidVisaByAccountId' => $nextUnpaidVisaByAccountId ?? [],
                'urgentVisaExpiryByAccountId' => $urgentVisaExpiryByAccountId ?? [],
            ])
        </div>
    </div>
</div>

<div class="modal fade" id="createaccount" tabindex="-1" data-bs-backdrop="static" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Create License Expense Account</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form action="{{ route('LicenseExpense.accountcreate') }}" method="POST" id="licenseCreateAccountForm">
                    @csrf
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="rider_id" class="form-label">Select Rider</label>
                            <select class="form-select" id="rider_id" name="rider_id" required>
                                <option value="">Select</option>
                                @foreach($riders as $r)
                                <option value="{{ $r->id }}">{{ $r->rider_id }} - {{ $r->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="license_category_id" class="form-label">License Category</label>
                            <select class="form-select" id="license_category_id" name="license_category_id" required>
                                <option value="">Select rider first</option>
                                @foreach($licenseCategories ?? [] as $cat)
                                <option value="{{ $cat->id }}" disabled>{{ $cat->name }}</option>
                                @endforeach
                            </select>
                            <div class="form-text" id="license_category_help">
                                Tickets are generated only from statuses in the selected license category. Accounts must be created in category order.
                            </div>
                        </div>
                        <div class="col-12 text-end">
                            <button type="submit" class="btn btn-primary">Create</button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>
@endsection
@section('page-script')
<style>
    .content-header .btn,
    .card .btn:not(.btn-close):not(.rounded-pill),
    .modal .btn:not(.btn-close) {
        box-sizing: border-box;
        height: 36px;
        min-height: 36px;
        max-height: 36px;
        padding: 0 12px;
        font-size: 13px;
        font-weight: 700;
        line-height: 1;
        border-radius: 9px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }
    /* Continuous ticker uses overflow hidden on the container (riders-styles). */
    .license-account-slider.fleet-supervisor-slider-container:not(.ticker-mode) {
        overflow: visible;
    }
    .license-account-slider .fleet-stat-value {
        font-weight: 700;
        font-variant-numeric: tabular-nums;
    }
    .fleet-stat.active-selected {
        transform: scale(1.05);
        box-shadow: 0 4px 12px rgba(16, 185, 129, 0.35);
        border-width: 2px;
    }
    .fleet-stat.inactive.active-selected {
        box-shadow: 0 4px 12px rgba(239, 68, 68, 0.35);
    }
    .fleet-supervisor-card.filtered .fleet-stat {
        background: rgba(255, 255, 255, 0.85);
        border-radius: 6px;
    }
</style>
@include('delete_requests._confirm_delete_script', [
    'entityName' => 'License Expense Account',
    'confirmText' => 'This will submit a delete request or move the account to the Recycle Bin.',
    'method' => 'GET',
])
<script type="text/javascript">
    function filterByLicenseStatus(LicenseStatusId) {
        var url = new URL(window.location.href);
        url.searchParams.delete('license_status_id');
        url.searchParams.delete('payment_status');
        url.searchParams.set('license_status_id', LicenseStatusId);
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    function filterByLicenseStatusPayment(LicenseStatusId, paymentKey) {
        var url = new URL(window.location.href);
        var currentId = url.searchParams.get('license_status_id');
        var currentPayment = url.searchParams.get('payment_status');
        if (currentId === String(LicenseStatusId) && currentPayment === paymentKey) {
            url.searchParams.delete('payment_status');
        } else {
            url.searchParams.set('license_status_id', LicenseStatusId);
            url.searchParams.set('payment_status', paymentKey);
        }
        url.searchParams.delete('page');
        window.location.href = url.toString();
    }

    function initVisaAccountFleetSlider() {
        var sliderTrack = document.getElementById('licenseSliderTrack');
        if (!sliderTrack || sliderTrack.dataset.tickerInit === '1') {
            return;
        }

        var cards = sliderTrack.querySelectorAll('.fleet-supervisor-card');
        if (!cards.length) {
            return;
        }

        var container = sliderTrack.closest('.fleet-supervisor-slider-container');
        if (container) {
            container.classList.add('ticker-mode');
        }

        sliderTrack.dataset.tickerInit = '1';

        if (cards.length < 2) {
            return;
        }

        var computedTrackStyle = window.getComputedStyle(sliderTrack);
        var gap = parseFloat(computedTrackStyle.columnGap || computedTrackStyle.gap || '16') || 16;
        var isAnimating = false;

        function slideNextCard() {
            if (isAnimating) {
                return;
            }
            var firstCard = sliderTrack.querySelector('.fleet-supervisor-card');
            if (!firstCard) {
                return;
            }
            isAnimating = true;
            var shiftAmount = firstCard.offsetWidth + gap;
            sliderTrack.style.transition = 'transform 520ms ease';
            sliderTrack.style.transform = 'translateX(-' + shiftAmount + 'px)';

            window.setTimeout(function() {
                sliderTrack.style.transition = 'none';
                sliderTrack.style.transform = 'translateX(0)';
                sliderTrack.appendChild(firstCard);
                void sliderTrack.offsetWidth;
                isAnimating = false;
            }, 540);
        }

        var intervalId = window.setInterval(slideNextCard, 2600);
        sliderTrack.dataset.tickerIntervalId = String(intervalId);
    }

    $(document).ready(function() {
        var $createModal = $('#createaccount');
        var $riderSelect = $('#rider_id');
        var $categorySelect = $('#license_category_id');
        var $categoryHelp = $('#license_category_help');
        var eligibleCategoriesUrlTemplate = @json(route('LicenseExpense.eligibleLicenseCategories', ['riderId' => '__ID__']));
        var allCategories = @json(($licenseCategories ?? collect())->map(fn($c) => ['id' => (int) $c->id, 'name' => $c->name])->values());

        $riderSelect.select2({
            dropdownParent: $createModal,
            placeholder: "Rider",
            allowClear: true
        });
        $('#payment_status').select2({
            dropdownParent: $('#searchModal'),
            placeholder: "Filter By Payment Status",
            allowClear: true
        });

        function resetCategoryOptions(message) {
            $categorySelect.empty().append($('<option>', { value: '', text: message || 'Select rider first' }));
            allCategories.forEach(function(cat) {
                $categorySelect.append($('<option>', { value: cat.id, text: cat.name, disabled: true }));
            });
            $categoryHelp.text('Tickets are generated only from statuses in the selected license category. Accounts must be created in category order.');
        }

        function loadEligibleCategories(riderId) {
            if (!riderId) {
                resetCategoryOptions('Select rider first');
                return;
            }
            var url = eligibleCategoriesUrlTemplate.replace('__ID__', String(riderId));
            $categorySelect.prop('disabled', true);
            $.getJSON(url).done(function(resp) {
                var categories = (resp && resp.categories) ? resp.categories : [];
                $categorySelect.empty();
                if (!categories.length) {
                    $categorySelect.append($('<option>', { value: '', text: 'No category available' }));
                    $categoryHelp.text('All active categories already have accounts, or a previous category still has unpaid entries.');
                } else {
                    $categorySelect.append($('<option>', { value: '', text: 'Select category' }));
                    categories.forEach(function(cat) {
                        $categorySelect.append($('<option>', { value: cat.id, text: cat.name }));
                    });
                    if (categories.length === 1) {
                        $categorySelect.val(String(categories[0].id));
                    }
                    $categoryHelp.text('Only the next allowed category is shown. Tickets come from that category\'s statuses.');
                }
            }).fail(function() {
                resetCategoryOptions('Unable to load categories');
            }).always(function() {
                $categorySelect.prop('disabled', false);
            });
        }

        $riderSelect.on('change', function() {
            loadEligibleCategories($(this).val());
        });

        setTimeout(initVisaAccountFleetSlider, 150);
    });

    $(document).on('click', '.js-delete-expense-account', function() {
        var url = $(this).data('delete-url');
        if (url) {
            confirmDelete(url);
        }
    });
</script>
@endsection
