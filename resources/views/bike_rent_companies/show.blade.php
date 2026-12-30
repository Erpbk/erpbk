@extends('bike_rent_companies.view')

@section('page_content')
@php
    $bikeRentCompany = $bikeRentCompany ?? $customer ?? null;
    $vf = static fn (string $f): bool => field_visible('bike_rent_company', $f);
    $isIndividual = ($bikeRentCompany->party_type ?? null) === 'individual';
@endphp
<div class="rider-info-group">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <b>Customer Information</b>
            @isset($bikeRentCompany)
            <a class="btn btn-sm edit-btn show-modal"
               href="javascript:void(0);"
               data-title="Edit customer"
               data-size="lg"
               data-action="{{ route('bikeRentCompanies.edit', $bikeRentCompany->id) }}">
                <i class="ti ti-edit"></i>
            </a>
            @endisset
        </div>
        <div class="card-body">
            <div class="rider-info-fields">
                @if($vf('name'))
                <div class="rider-info-field">
                    <label>Name</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->name ?: '—' }}</div>
                </div>
                @endif
                @if($bikeRentCompany->customer_type === 'bike_rental')
                <div class="rider-info-field">
                    <label>Type</label>
                    <div class="rider-info-field-value">{{ $isIndividual ? 'Individual' : 'Company' }}</div>
                </div>
                @endif
                @if($vf('company_contact'))
                <div class="rider-info-field">
                    <label>Contact</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->company_contact ?: '—' }}</div>
                </div>
                @endif
                @if($vf('email'))
                <div class="rider-info-field">
                    <label>Email</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->email ?: '—' }}</div>
                </div>
                @endif
                @if($vf('status'))
                <div class="rider-info-field">
                    <label>Status</label>
                    <div class="rider-info-field-value">{{ ((int) $bikeRentCompany->status === 1) ? 'Active' : 'Inactive' }}</div>
                </div>
                @endif
                <div class="rider-info-field is-full-row">
                    <label>Chart of accounts</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->account ? ($bikeRentCompany->account->account_code . ' — ' . $bikeRentCompany->account->name) : '—' }}</div>
                </div>
                @if($vf('address'))
                <div class="rider-info-field is-full-row">
                    <label>Address</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->address ?: '—' }}</div>
                </div>
                @endif
            </div>
        </div>
    </div>

    @if($isIndividual)
    <div class="card">
        <div class="card-header">
            <b>Identity Information</b>
        </div>
        <div class="card-body">
            <div class="rider-info-fields">
                <div class="rider-info-field">
                    <label>Emirates ID</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->emirates_id ?: '—' }}</div>
                </div>
                <div class="rider-info-field">
                    <label>Emirates ID expiry</label>
                    <div class="rider-info-field-value">
                        @if($bikeRentCompany->emirates_expiry)
                            @include('riders._document_expiry_badge', ['badge' => \App\Support\EntityExpiry::badgeForDate($bikeRentCompany->emirates_expiry, 'Emirates ID')])
                        @else
                            —
                        @endif
                    </div>
                </div>
                <div class="rider-info-field">
                    <label>Passport no</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->passport_no ?: '—' }}</div>
                </div>
                <div class="rider-info-field">
                    <label>Passport expiry</label>
                    <div class="rider-info-field-value">
                        @if($bikeRentCompany->passport_expiry)
                            @include('riders._document_expiry_badge', ['badge' => \App\Support\EntityExpiry::badgeForDate($bikeRentCompany->passport_expiry, 'Passport')])
                        @else
                            —
                        @endif
                    </div>
                </div>
                <div class="rider-info-field">
                    <label>Date of birth</label>
                    <div class="rider-info-field-value">{{ optional($bikeRentCompany->dob)->format('d-m-Y') ?: '—' }}</div>
                </div>
                <div class="rider-info-field">
                    <label>Nationality</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->nationality ?: '—' }}</div>
                </div>
                <div class="rider-info-field">
                    <label>License no</label>
                    <div class="rider-info-field-value">{{ $bikeRentCompany->license_no ?: '—' }}</div>
                </div>
                <div class="rider-info-field">
                    <label>License expiry</label>
                    <div class="rider-info-field-value">
                        @if($bikeRentCompany->license_expiry)
                            @include('riders._document_expiry_badge', ['badge' => \App\Support\EntityExpiry::badgeForDate($bikeRentCompany->license_expiry, 'License')])
                        @else
                            —
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
    @endif
</div>
@endsection
