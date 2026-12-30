@include('bikes.partials.assign_modal_styles')
@once
<style id="company-form-field-styles">
  .bike-assign-form .company-individual-fields:not(.d-none) {
    display: contents;
  }

  .bike-assign-form .bike-assign-fields > .col-sm-12,
  .bike-assign-form .bike-assign-fields > .form-group.col-sm-12 {
    grid-column: 1 / -1;
    width: 100% !important;
  }

  .bike-assign-form .company-branch-hint {
    grid-column: 1 / -1;
    margin: 0;
    padding: 8px 12px;
    border: 1px solid #F3D7A1;
    border-radius: 8px;
    background: #FFF8EB;
    color: #8A5A00;
    font-size: 12px;
    font-weight: 600;
    line-height: 1.4;
  }

  .bike-assign-form .company-status-box {
    display: flex;
    align-items: center;
    gap: 8px;
    min-height: 38px;
    padding: 0 12px;
    border: 1px solid #D5DEEC;
    border-left: 3px solid #2F5FCF;
    border-radius: 8px;
    background: #fff;
  }

  .bike-assign-form .company-status-box .form-check-input {
    margin: 0;
    float: none;
  }

  .bike-assign-form .company-status-box label {
    margin: 0;
    color: #0F1E36;
    font-size: 13px;
    font-weight: 600;
  }

  .bike-assign-form .company-party-options {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 10px;
  }

  .bike-assign-form .company-party-option {
    display: flex !important;
    align-items: center;
    gap: 10px;
    margin: 0 !important;
    min-height: 58px;
    padding: 10px 12px;
    border: 1px solid #D5DEEC;
    border-radius: 10px;
    background: #fff;
    cursor: pointer;
    transition: border-color 0.15s ease, background 0.15s ease, box-shadow 0.15s ease;
  }

  .bike-assign-form .company-party-option:hover {
    border-color: #93C5FD;
    background: #F8FBFF;
  }

  .bike-assign-form .company-party-input {
    position: absolute;
    opacity: 0;
    pointer-events: none;
  }

  .bike-assign-form .company-party-icon {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    width: 34px;
    height: 34px;
    border-radius: 8px;
    background: #EEF3FC;
    color: #2F5FCF;
    flex: none;
  }

  .bike-assign-form .company-party-icon i {
    font-size: 18px;
    line-height: 1;
  }

  .bike-assign-form .company-party-copy {
    display: flex;
    flex-direction: column;
    gap: 1px;
    min-width: 0;
  }

  .bike-assign-form .company-party-copy strong {
    color: #0F1E36;
    font-size: 13px;
    font-weight: 700;
    line-height: 1.2;
  }

  .bike-assign-form .company-party-copy small {
    color: #6B7C93;
    font-size: 11.5px;
    font-weight: 500;
    line-height: 1.3;
  }

  .bike-assign-form .company-party-option:has(.company-party-input:checked) {
    border-color: #2F5FCF;
    background: #F3F7FF;
    box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.12);
  }

  .bike-assign-form .company-party-option:has(.company-party-input:checked) .company-party-icon {
    background: #2F5FCF;
    color: #fff;
  }

  .bike-assign-form .company-party-option:has(.company-party-input:checked) .company-party-copy strong {
    color: #1E4B8E;
  }

  .bike-assign-form .company-party-option:has(.company-party-input:focus-visible) {
    box-shadow: 0 0 0 3px rgba(47, 95, 207, 0.18);
  }

  @media (max-width: 575.98px) {
    .bike-assign-form .company-party-options {
      grid-template-columns: 1fr;
    }
  }

  .bike-assign-form .form-group > .d-flex {
    display: grid !important;
    grid-template-columns: minmax(0, 1fr) minmax(220px, 280px);
    align-items: end;
    gap: 6px 12px;
    margin-bottom: 6px !important;
  }

  .bike-assign-form .form-group > .d-flex > label {
    margin-bottom: 0;
    align-self: center;
  }

  .bike-assign-form .form-group > .d-flex > div {
    display: flex !important;
    flex-direction: column;
    align-items: stretch !important;
    width: 100%;
    min-width: 0 !important;
    max-width: none !important;
    gap: 4px;
  }

  .bike-assign-form .form-control-sm {
    height: 38px !important;
    min-height: 38px !important;
    padding: 7px 12px !important;
    font-size: 13px !important;
  }

  .bike-assign-form .form-group small.text-muted {
    display: block;
    margin-top: 4px;
    color: #6b7280 !important;
    font-size: 12px;
    font-weight: 500;
  }

  @media (max-width: 767.98px) {
    .bike-assign-form .form-group > .d-flex {
      grid-template-columns: 1fr;
    }
  }
</style>
@endonce

@php
    $customerType = $type ?? ($bikeRentCompany->customer_type ?? 'bike_rental');
    $partyType = old(
        'party_type',
        isset($bikeRentCompany)
            ? ($bikeRentCompany->party_type ?? 'company')
            : ($partyType ?? request('party_type', 'company'))
    );
    $lockPartyType = $customerType === 'bike_rental'
        && ! isset($bikeRentCompany)
        && in_array($partyType, ['company', 'individual'], true);
    $nationalityOptions = ['' => 'Select'] + \App\Models\Countries::query()->orderBy('name')->pluck('name', 'name')->all();
@endphp
<input type="hidden" name="customer_type" value="{{ $customerType }}">
<div class="bike-assign-fields">
@if($customerType === 'garage')
    <input type="hidden" name="party_type" value="company">
@elseif($lockPartyType)
    <input type="hidden" name="party_type" value="{{ $partyType }}">
@else
    <div class="form-group bike-assign-span">
        <label class="d-block">Customer type</label>
        <div class="company-party-options" role="radiogroup" aria-label="Customer type">
            <label class="company-party-option" for="party_type_company">
                <input class="company-party-input" type="radio" name="party_type" id="party_type_company" value="company" {{ $partyType !== 'individual' ? 'checked' : '' }}>
                <span class="company-party-icon"><i class="ti ti-building"></i></span>
                <span class="company-party-copy">
                    <strong>Company</strong>
                    <small>Registered business</small>
                </span>
            </label>
            <label class="company-party-option" for="party_type_individual">
                <input class="company-party-input" type="radio" name="party_type" id="party_type_individual" value="individual" {{ $partyType === 'individual' ? 'checked' : '' }}>
                <span class="company-party-icon"><i class="ti ti-user"></i></span>
                <span class="company-party-copy">
                    <strong>Individual</strong>
                    <small>Personal customer</small>
                </span>
            </label>
        </div>
    </div>
@endif

    <div class="form-group">
        {!! Form::label('name', 'Name:') !!}
        {!! Form::text('name', null, ['class' => 'form-control', 'maxlength' => 255, 'required' => true]) !!}
    </div>

    <div class="form-group">
        {!! Form::label('company_contact', 'Contact:') !!}
        {!! Form::text('company_contact', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
    </div>

    <div class="form-group">
        {!! Form::label('email', 'Email:') !!}
        {!! Form::email('email', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
    </div>

    <div class="form-group">
        {!! Form::label('branch_id', 'Branch:', ['class' => 'required']) !!}
        {!! Form::select('branch_id', auth()->user()->branchDropdown(true), null, ['class' => 'form-select select2']) !!}
    </div>

    <div class="form-group bike-assign-span">
        {!! Form::label('address', 'Address:') !!}
        {!! Form::textarea('address', null, ['class' => 'form-control', 'rows' => 2, 'maxlength' => 500]) !!}
    </div>

    <div class="company-branch-hint">Select <b>All</b> in Branch if this customer applies to all branches.</div>

    <div id="individual-fields" class="company-individual-fields {{ $customerType === 'bike_rental' && $partyType === 'individual' ? '' : 'd-none' }}">
        <div class="form-group">
            {!! Form::label('emirates_id', 'Emirates ID:') !!}
            {!! Form::text('emirates_id', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
        </div>
        <div class="form-group">
            {!! Form::label('emirates_expiry', 'Emirates ID expiry:') !!}
            {!! Form::date('emirates_expiry', null, ['class' => 'form-control']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('passport_no', 'Passport no:') !!}
            {!! Form::text('passport_no', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
        </div>
        <div class="form-group">
            {!! Form::label('passport_expiry', 'Passport expiry:') !!}
            {!! Form::date('passport_expiry', null, ['class' => 'form-control']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('dob', 'Date of birth:') !!}
            {!! Form::date('dob', null, ['class' => 'form-control']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('nationality', 'Nationality:') !!}
            {!! Form::select('nationality', $nationalityOptions, null, ['class' => 'form-select select2']) !!}
        </div>
        <div class="form-group">
            {!! Form::label('license_no', 'License no:') !!}
            {!! Form::text('license_no', null, ['class' => 'form-control', 'maxlength' => 255]) !!}
        </div>
        <div class="form-group">
            {!! Form::label('license_expiry', 'License expiry:') !!}
            {!! Form::date('license_expiry', null, ['class' => 'form-control']) !!}
        </div>
    </div>

    <div class="form-group">
        <label>Status</label>
        <div class="company-status-box">
            <input type="hidden" name="status" value="2" />
            <input type="checkbox" name="status" id="company_active_status" class="form-check-input" value="1" @isset($bikeRentCompany) @if($bikeRentCompany->status == 1) checked @endif @else checked @endisset/>
            <label for="company_active_status" class="pt-0">Is Active</label>
        </div>
    </div>

@if($customerType === 'bike_rental')
<script>
    (function () {
        function toggleIndividualFields() {
            var isIndividual = document.getElementById('party_type_individual') && document.getElementById('party_type_individual').checked;
            var wrap = document.getElementById('individual-fields');
            if (!wrap) {
                return;
            }
            wrap.classList.toggle('d-none', !isIndividual);
        }
        document.querySelectorAll('input[name="party_type"]').forEach(function (el) {
            el.addEventListener('change', toggleIndividualFields);
        });
        toggleIndividualFields();
    })();
</script>
@endif

@include('invoices.partials.party_invoice_note_fields', ['party' => $bikeRentCompany ?? $bike_rent_company ?? null, 'defaultsModule' => 'leasing_company_billing_invoices'])
</div>
