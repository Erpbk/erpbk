@php
  $banks = \App\Models\Banks::orderBy('name')->pluck('name', 'id')->prepend('Select Bank', '');
  $branchDropdown = auth()->user()->branchDropdown(true);
  $disabled = ! ($editMode ?? false);
@endphp
<form id="loanInfoForm" method="POST" action="{{ route('loans.updateInformation', $loan->id) }}">
  @csrf
  @method('PUT')
  <div class="card loan-mcard mb-3">
    <div class="loan-mhdr">
      <div class="loan-hic"><i class="ti ti-building-bank"></i></div>
      <div class="loan-htt">
        <b>Bank Information</b>
        <span>Lender details and contact</span>
      </div>
    </div>
    <div class="loan-mbody">
      <div class="lp-f">
        <div class="w2">
          <label>Bank / Lender Name <em>*</em></label>
          <input name="bank_name" value="{{ old('bank_name', $loan->bank_name) }}" {{ $disabled ? 'disabled' : 'required' }} placeholder="e.g. RakBank">
        </div>
        <div>
          <label>Branch</label>
          <select name="branch_id" {{ $disabled ? 'disabled' : '' }}>
            @foreach($branchDropdown as $bid => $bname)
            <option value="{{ $bid }}" @selected((string) old('branch_id', $loan->branch_id) === (string) $bid)>{{ $bname }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label>Loan Account No.</label>
          <input name="loan_account_no" value="{{ old('loan_account_no', $loan->loan_account_no) }}" {{ $disabled ? 'disabled' : '' }} placeholder="20678070">
        </div>
        <div>
          <label>IBAN</label>
          <input name="iban" value="{{ old('iban', $loan->iban) }}" {{ $disabled ? 'disabled' : '' }} placeholder="AE..">
        </div>
        <div>
          <label>Bank Branch / City</label>
          <input name="bank_branch_city" value="{{ old('bank_branch_city', $loan->bank_branch_city) }}" {{ $disabled ? 'disabled' : '' }} placeholder="Dubai Main">
        </div>
        <div>
          <label>Relationship Manager</label>
          <input name="relationship_manager" value="{{ old('relationship_manager', $loan->relationship_manager) }}" {{ $disabled ? 'disabled' : '' }} placeholder="Name">
        </div>
        <div>
          <label>RM Contact</label>
          <input name="rm_contact" value="{{ old('rm_contact', $loan->rm_contact) }}" {{ $disabled ? 'disabled' : '' }} placeholder="05XXXXXXXX">
        </div>
        <div>
          <label>RM Email</label>
          <input type="email" name="rm_email" value="{{ old('rm_email', $loan->rm_email) }}" {{ $disabled ? 'disabled' : '' }} placeholder="name@bank.ae">
        </div>
        <div>
          <label>Receiving Account</label>
          <select name="receiving_bank_id" {{ $disabled ? 'disabled' : '' }}>
            @foreach($banks as $bid => $bname)
            <option value="{{ $bid }}" @selected((string) old('receiving_bank_id', $loan->receiving_bank_id) === (string) $bid)>{{ $bname }}</option>
            @endforeach
          </select>
        </div>
        <div>
          <label>Repayment Account</label>
          <select name="paying_bank_id" {{ $disabled ? 'disabled' : '' }}>
            @foreach($banks as $bid => $bname)
            <option value="{{ $bid }}" @selected((string) old('paying_bank_id', $loan->paying_bank_id) === (string) $bid)>{{ $bname }}</option>
            @endforeach
          </select>
        </div>
        <div class="w2">
          <label>Notes</label>
          <textarea name="notes" {{ $disabled ? 'disabled' : '' }}>{{ old('notes', $loan->notes) }}</textarea>
        </div>
      </div>
    </div>
  </div>

  @if($loan->isEditable() || $loan->status === 'draft')
  <div class="card loan-mcard mb-3">
    <div class="loan-mhdr">
      <div class="loan-hic"><i class="ti ti-percentage"></i></div>
      <div class="loan-htt">
        <b>Loan Terms</b>
        <span>Principal, rate, term and schedule start</span>
      </div>
    </div>
    <div class="loan-mbody">
      <div class="lp-f">
        <div>
          <label>Principal Amount <em>*</em></label>
          <input type="number" step="0.01" name="principal_amount" value="{{ old('principal_amount', $loan->principal_amount) }}" {{ $disabled || ! $loan->isEditable() ? 'disabled' : 'required' }}>
        </div>
        <div>
          <label>Processing Fee</label>
          <input type="number" step="0.01" name="processing_fee" value="{{ old('processing_fee', $loan->processing_fee) }}" {{ $disabled || ! $loan->isEditable() ? 'disabled' : '' }}>
        </div>
        <div>
          <label>Annual Interest Rate (%) <em>*</em></label>
          <input type="number" step="0.01" name="interest_rate" value="{{ old('interest_rate', $loan->interest_rate) }}" {{ $disabled || ! $loan->isEditable() ? 'disabled' : 'required' }}>
        </div>
        <div>
          <label>Term (Months) <em>*</em></label>
          <input type="number" name="term_months" value="{{ old('term_months', $loan->term_months) }}" {{ $disabled || ! $loan->isEditable() ? 'disabled' : 'required' }}>
        </div>
        <div>
          <label>First Payment Date <em>*</em></label>
          <input type="date" name="first_payment_date" value="{{ old('first_payment_date', optional($loan->first_payment_date)->format('Y-m-d')) }}" {{ $disabled || ! $loan->isEditable() ? 'disabled' : 'required' }}>
        </div>
        <div>
          <label>Interest Calculation <em>*</em></label>
          <select name="interest_calculation_method" {{ $disabled || ! $loan->isEditable() ? 'disabled' : 'required' }}>
            @foreach(\App\Models\Loan::interestCalculationMethods() as $k => $label)
            <option value="{{ $k }}" @selected(old('interest_calculation_method', $loan->interest_calculation_method) === $k)>{{ $label }}</option>
            @endforeach
          </select>
        </div>
      </div>
    </div>
  </div>
  @endif
</form>
