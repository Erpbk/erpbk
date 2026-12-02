@php
  $fieldKey = $fieldKey ?? $key;
  $fieldLabel = $label ?? \App\Support\BankFormLayout::labelForFieldKey($fieldKey);
  $rfpEntity = 'bank';
  $rfpVisible = field_visible($rfpEntity, (string) $fieldKey);
  $rfpEditable = field_editable($rfpEntity, (string) $fieldKey);
  $rfpRequired = field_required($rfpEntity, (string) $fieldKey);
  $req = $rfpRequired && $rfpEditable;
  $lock = field_lock($rfpEntity, (string) $fieldKey);
  $selectLock = field_lock($rfpEntity, (string) $fieldKey, 'select');
  $baseAttrs = array_filter([
    'id' => $fieldKey,
    'disabled' => !$rfpEditable ? true : null,
  ], fn ($v) => $v !== null);
@endphp
@if ($rfpVisible)
@switch($fieldKey)
  @case('name')
    <div>
      <label for="name">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text('name', null, ['maxlength' => 255, 'placeholder' => 'e.g. RAK BANK'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @case('branch')
    <div>
      <label for="branch">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text('branch', null, ['maxlength' => 255, 'placeholder' => 'Bank branch / city'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @case('account_type')
    @php
      $accountTypeOptions = ['Cash' => 'Cash', 'Bank' => 'Bank'];
      $rawAccountType = old('account_type', isset($banks) ? $banks->account_type : 'Bank');
      $selectedAccountType = (is_string($rawAccountType) && stripos($rawAccountType, 'cash') !== false)
        ? 'Cash'
        : 'Bank';
    @endphp
    <div>
      <label for="account_type">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::select(
        'account_type',
        $accountTypeOptions,
        $selectedAccountType,
        ['placeholder' => null] + ($req ? ['required' => true] : []) + $selectLock + $baseAttrs
      ) !!}
    </div>
    @break
  @case('title')
    <div>
      <label for="title">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text('title', null, ['maxlength' => 255, 'placeholder' => 'Display title'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @case('account_no')
    <div>
      <label for="account_no">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text('account_no', null, ['maxlength' => 255, 'placeholder' => 'Account number'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @case('iban')
    <div>
      <label for="iban">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text('iban', null, ['maxlength' => 255, 'placeholder' => 'AE…'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @case('swift')
    <div>
      <label for="swift">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text('swift', null, ['maxlength' => 255, 'placeholder' => 'SWIFT / BIC'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @case('balance')
    <div>
      <label for="balance">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::number('balance', null, ['step' => '0.01', 'placeholder' => '0.00'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
      @if(!isset($banks) || empty($banks->id))
        <small class="bank-form-hint">A non-zero value posts an <b>Opening Balance JV</b> against the <b>Opening Balance Equity</b> account.</small>
      @endif
    </div>
    @break
  @case('branch_id')
    <div class="w2">
      <label for="branch_id">{{ $fieldLabel }} <em>*</em></label>
      {!! Form::select('branch_id', auth()->user()->branchDropdown(true), null, $selectLock + $baseAttrs) !!}
      <small class="bank-form-hint">Select <b>All</b> if this account is used by multiple company branches.</small>
    </div>
    @break
  @case('status')
    <div>
      <label>{{ $fieldLabel }}</label>
      <div class="bank-form-check">
        <input type="hidden" name="status" value="2"/>
        <input type="checkbox" name="status" id="status" value="1"
          @isset($banks) @if($banks->status == 1) checked @endif @else checked @endisset
          {{ $rfpEditable ? '' : 'disabled' }}/>
        <label for="status">{{ __('Is Active') }}</label>
      </div>
    </div>
    @break
  @case('notes')
    <div class="w2">
      <label for="notes">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::textarea('notes', null, ['rows' => 3, 'placeholder' => 'Optional notes'] + ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
    @break
  @default
    <div>
      <label for="{{ $fieldKey }}">{{ $fieldLabel }}@if($req) <em>*</em>@endif</label>
      {!! Form::text($fieldKey, null, ($req ? ['required' => true] : []) + $lock + $baseAttrs) !!}
    </div>
@endswitch
@endif
