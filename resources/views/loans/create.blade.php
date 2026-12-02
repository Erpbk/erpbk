@extends('layouts.app', ['hideModuleTopBarSlider' => true])
@section('title', 'Add Bank Loan')

@push('third_party_stylesheets')
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
<link rel="stylesheet" href="{{ asset('css/loan-module.css') }}?v={{ @filemtime(public_path('css/loan-module.css')) ?: '20260302-lpbh' }}">
@endpush

@section('content')
@php
  $loan = $loan ?? new \App\Models\Loan(['status' => 'draft', 'interest_calculation_method' => \App\Models\Loan::INTEREST_REDUCING]);
  $banks = \App\Models\Banks::orderBy('name')->pluck('name', 'id')->prepend('Select Bank', '');
  $branchDropdown = auth()->user()->branchDropdown(true);
@endphp
{{-- Soft-nav fragment hook: create is a shell route; wrap for future partial HTML. --}}
<div data-soft-nav-fragment="loans-create" class="loan-module loan-prof pt-3">
  @include('flash::message')
  <div class="lp-grid">
    <aside class="lp-side">
      <div class="lp-st st-draft"><span>New</span></div>
      <div class="lp-logo" style="cursor:default;margin-top:58px">
        <div class="ph"><b>+</b>New Bank Loan</div>
      </div>
      <div class="lp-name">Add Bank Loan</div>
      <div class="lp-no">Draft</div>
      <h6 class="lp-bh entity-view-card-section-title">Basic Information</h6>
      <div class="lp-kv"><i class="ti ti-info-circle"></i><div><small>Step</small><b>1 · Save account first</b></div></div>
    </aside>
    <div class="lp-main">
      <div class="nav-align-top loan-profile-tabs mb-3">
        <div class="card loan-view-nav-card">
          <div class="card-body p-2">
            <div class="d-flex align-items-center flex-nowrap loan-view-nav-inner gap-2">
              <div class="loan-view-nav-scroll flex-grow-1" style="min-width:0;">
                <ul class="nav nav-pills flex-nowrap mb-0">
                  <li class="nav-item"><span class="nav-link active"><i class="ti ti-user-check ti-sm me-1_5"></i>Information</span></li>
                  <li class="nav-item"><span class="nav-link disabled locked"><i class="ti ti-calendar-event ti-sm me-1_5"></i>Installment Plan</span></li>
                  <li class="nav-item"><span class="nav-link disabled locked"><i class="ti ti-book ti-sm me-1_5"></i>Ledger</span></li>
                  <li class="nav-item"><span class="nav-link disabled locked"><i class="ti ti-file-upload ti-sm me-1_5"></i>Documents</span></li>
                </ul>
              </div>
              <a href="{{ route('loans.index') }}" class="loan-btn flex-shrink-0"><i class="ti ti-arrow-left"></i> Back</a>
            </div>
          </div>
        </div>
      </div>

      <form method="POST" action="{{ route('loans.store') }}" id="loanCreateForm">
        @csrf
        <div class="card loan-mcard mb-3">
          <div class="loan-mhdr">
            <div class="loan-hic"><i class="ti ti-building-bank"></i></div>
            <div class="loan-htt"><b>Bank Information</b><span>Lender details and contact</span></div>
          </div>
          <div class="loan-mbody">
          <div class="lp-f">
            <div class="w2">
              <label>Bank / Lender Name <em>*</em></label>
              <input name="bank_name" value="{{ old('bank_name') }}" required placeholder="e.g. RakBank">
            </div>
            <div>
              <label>Branch</label>
              <select name="branch_id">
                @foreach($branchDropdown as $bid => $bname)
                <option value="{{ $bid }}" @selected((string) old('branch_id') === (string) $bid)>{{ $bname }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label>Loan Account No.</label>
              <input name="loan_account_no" value="{{ old('loan_account_no') }}" placeholder="20678070">
            </div>
            <div>
              <label>IBAN</label>
              <input name="iban" value="{{ old('iban') }}" placeholder="AE..">
            </div>
            <div>
              <label>Bank Branch / City</label>
              <input name="bank_branch_city" value="{{ old('bank_branch_city') }}">
            </div>
            <div>
              <label>Relationship Manager</label>
              <input name="relationship_manager" value="{{ old('relationship_manager') }}">
            </div>
            <div>
              <label>RM Contact</label>
              <input name="rm_contact" value="{{ old('rm_contact') }}">
            </div>
            <div>
              <label>RM Email</label>
              <input type="email" name="rm_email" value="{{ old('rm_email') }}">
            </div>
            <div>
              <label>Receiving Account</label>
              <select name="receiving_bank_id">
                @foreach($banks as $bid => $bname)
                <option value="{{ $bid }}" @selected((string) old('receiving_bank_id') === (string) $bid)>{{ $bname }}</option>
                @endforeach
              </select>
            </div>
            <div>
              <label>Repayment Account</label>
              <select name="paying_bank_id">
                @foreach($banks as $bid => $bname)
                <option value="{{ $bid }}" @selected((string) old('paying_bank_id') === (string) $bid)>{{ $bname }}</option>
                @endforeach
              </select>
            </div>
          </div>
          </div>
        </div>
        <div class="card loan-mcard mb-3">
          <div class="loan-mhdr">
            <div class="loan-hic"><i class="ti ti-percentage"></i></div>
            <div class="loan-htt"><b>Loan Terms</b><span>Principal, rate, term and schedule start</span></div>
          </div>
          <div class="loan-mbody">
          <div class="lp-f">
            <div>
              <label>Principal Amount <em>*</em></label>
              <input type="number" step="0.01" name="principal_amount" value="{{ old('principal_amount') }}" required>
            </div>
            <div>
              <label>Processing Fee</label>
              <input type="number" step="0.01" name="processing_fee" value="{{ old('processing_fee', 0) }}">
            </div>
            <div>
              <label>Annual Interest Rate (%) <em>*</em></label>
              <input type="number" step="0.01" name="interest_rate" value="{{ old('interest_rate') }}" required>
            </div>
            <div>
              <label>Term (Months) <em>*</em></label>
              <input type="number" name="term_months" value="{{ old('term_months') }}" required>
            </div>
            <div>
              <label>First Payment Date <em>*</em></label>
              <input type="date" name="first_payment_date" value="{{ old('first_payment_date') }}" required>
            </div>
            <div>
              <label>Interest Calculation <em>*</em></label>
              <select name="interest_calculation_method" required>
                @foreach(\App\Models\Loan::interestCalculationMethods() as $k => $label)
                <option value="{{ $k }}" @selected(old('interest_calculation_method', \App\Models\Loan::INTEREST_REDUCING) === $k)>{{ $label }}</option>
                @endforeach
              </select>
            </div>
            <div class="w2">
              <label>Notes</label>
              <textarea name="notes">{{ old('notes') }}</textarea>
            </div>
          </div>
          </div>
        </div>
      </form>
    </div>
  </div>
  <div class="lp-bar">
    <a href="{{ route('loans.index') }}" class="loan-btn">Cancel</a>
    <button type="submit" form="loanCreateForm" class="loan-btn green"><i class="ti ti-check"></i> Save Account &amp; Next</button>
  </div>
</div>
@endsection

@section('page-script')
{{-- Soft-nav binder stays in page-script (once per layout); page-specific init belongs in content/fragment. --}}
<script src="{{ asset('js/loans-content-nav.js') }}?v=20260301d"></script>
@endsection
