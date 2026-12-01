@php
$isEdit = isset($riders);
$value = null;
if ($item->kind === 'fixed') {
$name = $item->field_key;
$value = $isEdit ? $riders->{$item->field_key} : old($item->field_key);
} else {
$name = 'custom_field_values[' . $item->field->id . ']';
if ($isEdit && is_array($riders->custom_field_values ?? null)) {
$value = $riders->custom_field_values[$item->field->id] ?? $item->field->default_value ?? null;
} else {
$value = old('custom_field_values.' . $item->field->id) ?? $item->field->default_value ?? null;
}
}
$rfpEntity = 'rider';
$rfpField = $item->kind === 'fixed' ? $item->field_key : ('cf_' . $item->field->id);
$rfpVisible = field_visible($rfpEntity, (string) $rfpField);
$rfpEditable = field_editable($rfpEntity, (string) $rfpField);
$rfpRequired = field_required($rfpEntity, (string) $rfpField);
$rfpInputLock = field_lock($rfpEntity, (string) $rfpField, 'input');
$rfpSelectLock = field_lock($rfpEntity, (string) $rfpField, 'select');
$docFieldMeta = ($item->kind === 'fixed')
  ? \App\Support\RiderDocumentReplacement::definitionForField((string) ($item->field_key ?? ''))
  : null;
$docInputAttrs = [];
if ($docFieldMeta) {
  $docInputAttrs = [
    'data-rider-document-key' => $docFieldMeta['key'],
    'data-rider-document-role' => $docFieldMeta['role'],
  ];
}
$expiryBadge = ($docFieldMeta && ($docFieldMeta['role'] ?? '') === 'expiry' && isset($riders) && $riders instanceof \App\Models\Riders)
  ? \App\Support\RiderDocumentReplacement::expiryBadgeForField($riders, (string) ($item->field_key ?? ''), $value)
  : null;
$fieldType = $item->kind === 'fixed'
  ? (string) (($item->spec['type'] ?? 'text'))
  : (string) ($item->field->data_type ?? 'text');
$fieldLabel = (string) ($item->kind === 'fixed' ? ($item->label ?? '') : ($item->field->label ?? ''));
$fieldKeyLower = strtolower((string) ($item->kind === 'fixed' ? ($item->field_key ?? '') : ''));
$labelLower = strtolower($fieldLabel);
$isReferenceField = $fieldKeyLower === 'rider_reference'
  || str_contains($fieldKeyLower, 'rider_reference')
  || str_contains($labelLower, 'reference of rider')
  || $labelLower === 'reference rider'
  || $labelLower === 'rider reference';
$isMultiline = $isReferenceField
  || in_array($fieldType, ['textarea', 'text_area', 'longtext'], true);
$fieldClasses = 'rider-info-field';
if ($isMultiline) {
  $fieldClasses .= ' is-multiline';
}
if ($isReferenceField) {
  $fieldClasses .= ' is-full-row';
}
@endphp
@if ($rfpVisible)
<div class="{{ $fieldClasses }}" data-rfp-entity="rider" data-rfp-field="{{ $rfpField }}">
  @if ($item->kind === 'fixed')
  @php
  $spec = $item->spec;
  // Required is controlled only by Role Field Permissions (not hardcoded $spec['required']).
  $req = $rfpRequired && $rfpEditable;
  $isReadonly = !empty($spec['readonly'])
  || \App\Support\SimAssigneeContactSync::isManagedFixedFieldKey($item->field_key ?? null);
  $readonlyAttrs = $isReadonly
    ? (['readonly' => 'readonly', 'data-rfp-locked' => '1'] + ($rfpEditable ? [] : $rfpInputLock))
    : $rfpInputLock;
  // Date/datetime ignore readonly in some browsers — force disabled when locked.
  if (!$rfpEditable && in_array(($spec['type'] ?? ''), ['date', 'datetime'], true)) {
    $readonlyAttrs = $rfpSelectLock;
  }
  @endphp
  @if (($spec['type'] ?? 'text') === 'select')
  {!! Form::label($item->field_key, $item->label . ($req ? ':' : ''), $req ? ['class' => 'required fw-bold'] : []) !!}
  @php
  $opts = [];
  // Prefer user-configured options (stored in Rider Settings) when available.
  $rawOptions = $spec['options'] ?? null;
  $parsedOptions = [];
  if ($rawOptions !== null && $rawOptions !== '') {
  $lines = is_array($rawOptions) ? $rawOptions : preg_split('/\r\n|\r|\n/', (string) $rawOptions);
  foreach ($lines as $line) {
  $line = trim((string) $line);
  if ($line !== '') {
  $parsedOptions[] = $line;
  }
  }
  }

  // Nationality always uses the full countries table (ignore custom option overrides).
  if (($spec['dropdown'] ?? '') === 'countries') {
  $opts = \App\Models\Countries::list()->toArray();
  } elseif (!empty($parsedOptions)) {
  foreach ($parsedOptions as $opt) {
  // Store both key and label as the same value for now.
  $opts[$opt] = $opt;
  }
  } elseif (($spec['dropdown'] ?? '') === 'vendors') {
  $opts = \App\Models\Vendors::dropdown();
  } elseif (($spec['dropdown'] ?? '') === 'recruiters') {
  $opts = ['' => 'Select Recruiter'];
  foreach (company_table('recruiters')->where('status', 1)->get() as $r) {
  $opts[$r->id] = $r->name;
  }
  } elseif (($spec['dropdown'] ?? '') === 'accounts') {
  $opts = \App\Models\Accounts::dropdown(null) ?? ['' => 'Select'];
  } elseif (($spec['dropdown'] ?? '') === 'customers') {
  $opts = \App\Models\Customers::pluck('name', 'id')->prepend('Select', '')->toArray();
  } elseif (($spec['dropdown'] ?? '') === 'branch') {
  $opts = ['' => 'Select'];
  foreach (\App\Models\Branch::active()->orderBy('name')->get(['id', 'name', 'code']) as $__branch) {
  $opts[$__branch->id] = trim($__branch->name . ($__branch->code ? ' (' . $__branch->code . ')' : ''));
  }
  } else {
  $opts = Common::Dropdowns($spec['dropdown'] ?? '');
  }
  $hasEmptyOption = array_key_exists('', $opts);
  $selectAttributes = ['class' => 'form-select', 'id' => $item->field_key === 'rider_id' ? 'rider_id_field' : null];
  if (!$hasEmptyOption) {
  $selectAttributes['placeholder'] = 'Select ' . $item->label;
  }
  if ($req) {
  $selectAttributes['required'] = true;
  }
  $selectAttributes = $selectAttributes + $rfpSelectLock + $docInputAttrs;
  @endphp
  @if (!$rfpEditable && $value !== null && $value !== '')
  <input type="hidden" name="{{ $item->field_key }}" value="{{ $value }}" />
  @endif
  {!! Form::select($item->field_key, $opts, $value, $selectAttributes) !!}
  @if ($item->field_key === 'rider_id')
  <div class="invalid-feedback" id="rider_id_error" style="display: none;"></div>
  @endif
  @elseif (($spec['type'] ?? '') === 'textarea' || $isReferenceField)
  {!! Form::label($item->field_key, $item->label . ($req ? ':' : ''), $req ? ['class' => 'required fw-bold'] : []) !!}
  {!! Form::textarea($item->field_key, $value, ['class' => 'form-control', 'rows' => $spec['rows'] ?? ($isReferenceField ? 6 : 3)] + ($req ? ['required' => true] : []) + $readonlyAttrs + $docInputAttrs) !!}
  @elseif (($spec['type'] ?? '') === 'checkbox')
  <div class="form-check mt-4">
    <input type="hidden" name="{{ $item->field_key }}" value="{{ in_array($item->field_key, ['vat'], true) ? '2' : '0' }}" />
    {!! Form::checkbox($item->field_key, $spec['value'] ?? 1, $value == 1 || $value === true, ['class' => 'form-check-input', 'id' => 'field_' . $item->field_key] + $rfpSelectLock) !!}
    {!! Form::label('field_' . $item->field_key, $item->label, ['class' => 'form-check-label fw-bold pt-0' . ($req ? ' required' : '')]) !!}
  </div>
  @else
  <div class="d-flex align-items-center flex-wrap gap-1 mb-1">
    {!! Form::label($item->field_key, $item->label . ($req ? ':' : ''), ($req ? ['class' => 'required fw-bold mb-0'] : ['class' => 'mb-0'])) !!}
    @if ($expiryBadge)
      @include('riders._document_expiry_badge', ['badge' => $expiryBadge])
    @endif
  </div>
  @if ($item->field_key === 'rider_id')
  {!! Form::text($item->field_key, $value, ['class' => 'form-control', 'id' => 'rider_id_field'] + array_filter(['required' => $req, 'maxlength' => $spec['maxlength'] ?? null, 'placeholder' => $spec['placeholder'] ?? null]) + $readonlyAttrs + $docInputAttrs) !!}
  <div class="invalid-feedback" id="rider_id_error" style="display: none;"></div>
  @else
  {!! Form::input($spec['type'] ?? 'text', $item->field_key, $value, ['class' => 'form-control'] + array_filter(['required' => $req, 'maxlength' => $spec['maxlength'] ?? null, 'placeholder' => $spec['placeholder'] ?? null]) + $readonlyAttrs + $docInputAttrs) !!}
  @endif
  @endif
  @error($item->field_key)<span class="text-danger">{{ $message }}</span>@enderror
  @else
  @php
  $f = $item->field;
  $req = $rfpRequired && $rfpEditable;
  $isReadonly = \App\Support\SimAssigneeContactSync::isManagedCustomFieldId((int) $f->id, 'rider_custom_fields');
  $readonlyAttrs = $isReadonly
    ? (['readonly' => 'readonly', 'data-rfp-locked' => '1'] + ($rfpEditable ? [] : $rfpInputLock))
    : $rfpInputLock;
  if (!$rfpEditable && in_array(($f->data_type ?? ''), ['date', 'datetime'], true)) {
    $readonlyAttrs = $rfpSelectLock;
  }
  @endphp
  {!! Form::label($name, $f->label . ($req ? ':' : ''), $req ? ['class' => 'required fw-bold'] : []) !!}
  @if ($f->help_text)
  <p class="form-text small text-muted mb-1">{{ $f->help_text }}</p>
  @endif
  @switch($f->data_type)
  @case('textarea')
  {!! Form::textarea($name, $value, ['class' => 'form-control', 'rows' => $f->config['rows'] ?? ($isReferenceField ? 6 : 4)] + ($req ? ['required' => true] : []) + $readonlyAttrs) !!}
  @break
  @case('number')
  @case('decimal')
  {!! Form::input($f->data_type, $name, $value, ['class' => 'form-control', 'step' => $f->data_type === 'decimal' ? '0.01' : '1'] + ($req ? ['required' => true] : []) + $readonlyAttrs) !!}
  @break
  @case('date')
  {!! Form::date($name, $value ? (\Carbon\Carbon::parse($value)->format('Y-m-d')) : null, ['class' => 'form-control'] + ($req ? ['required' => true] : []) + $readonlyAttrs) !!}
  @break
  @case('datetime')
  {!! Form::input('datetime-local', $name, $value ? (\Carbon\Carbon::parse($value)->format('Y-m-d\TH:i')) : null, ['class' => 'form-control'] + ($req ? ['required' => true] : []) + $readonlyAttrs) !!}
  @break
  @case('dropdown')
  @php
  $lines = isset($f->config['options']) ? preg_split('/\r\n|\r|\n/', $f->config['options']) : [];
  $dd = ['' => 'Select'];
  foreach ($lines as $line) {
  $line = trim($line);
  if ($line !== '') $dd[$line] = $line;
  }
  @endphp
  @if (!$rfpEditable && $value !== null && $value !== '')
  <input type="hidden" name="{{ $name }}" value="{{ $value }}" />
  @endif
  {!! Form::select($name, $dd, $value, ['class' => 'form-select', 'placeholder' => 'Select'] + ($req ? ['required' => true] : []) + $rfpSelectLock) !!}
  @break
  @case('checkbox')
  <div class="form-check mt-2">
    <input type="hidden" name="{{ $name }}" value="0" />
    {!! Form::checkbox($name, '1', filter_var($value, FILTER_VALIDATE_BOOLEAN), ['class' => 'form-check-input', 'id' => 'cf_' . $f->id] + $rfpSelectLock) !!}
    <label class="form-check-label fw-bold" for="cf_{{ $f->id }}">Yes</label>
  </div>
  @break
  @default
  {!! Form::input($f->data_type === 'email' ? 'email' : ($f->data_type === 'url' ? 'url' : 'text'), $name, $value, ['class' => 'form-control'] + ($req ? ['required' => true] : []) + (!empty($f->config['placeholder']) ? ['placeholder' => $f->config['placeholder']] : []) + $readonlyAttrs) !!}
  @endswitch
  @error($name)<span class="text-danger">{{ $message }}</span>@enderror
  @endif
  @include('riders._document_replacement_upload')
</div>
@endif