@php
$fieldKey = $field->field_key;
$config = is_array($field->input_config) ? $field->input_config : [];
$spec = $field->resolvedInputSpec();
$inputType = $spec['type'] ?? 'text';
$assignGroup = $spec['assign_group'] ?? ($config['assign_group'] ?? null);
$isReadonly = !empty($spec['readonly']);
$label = $field->resolvedLabel();
$required = (bool) ($spec['required'] ?? false);
$colClass = in_array($inputType, ['textarea', 'file'], true) ? 'col-md-12' : 'col-md-3';
if ($fieldKey === 'notes') {
$colClass = $colClassOverride ?? 'col-md-4';
}
if ($fieldKey === 'condition_images') {
$colClass = $colClassOverride ?? 'col-md-8';
}
if (!empty($colClassOverride) && !in_array($fieldKey, ['notes', 'condition_images'], true)) {
$colClass = $colClassOverride;
}
$defaultAssignType = $defaultAssignType ?? '';
$groupHidden = $assignGroup && $assignGroup !== $defaultAssignType;
$groupClass = $assignGroup ? ('assign-group-' . $assignGroup . ($groupHidden ? ' hidden-field' : '')) : '';
$wrapperId = $fieldKey ? 'assign-field-' . $fieldKey : 'assign-custom-' . ($field->custom_field_id ?? $field->id);
$name = $fieldKey ?: 'custom_field_values[' . ($field->custom_field_id ?? $field->id) . ']';
$controlRequired = $required && ! $groupHidden;
$selectAttrs = ['class' => 'form-select select2'];
if ($controlRequired) {
$selectAttrs['required'] = true;
}
if ($groupHidden) {
$selectAttrs['disabled'] = true;
}
@endphp

@if($field->kind === 'custom' && $field->customField)
@php
$cf = $field->customField;
$name = 'custom_field_values[' . $cf->id . ']';
$value = old('custom_field_values.' . $cf->id, $cf->default_value);
@endphp
<div class="{{ $colClass }} form-group {{ $groupClass }}" id="{{ $wrapperId }}" data-assign-field="custom">
    <label>{{ $label }}@if($required)<span class="text-danger">*</span>@endif</label>
    @if($cf->help_text)
    <small class="text-muted d-block mb-1">{{ $cf->help_text }}</small>
    @endif
    @if($inputType === 'textarea')
    <textarea name="{{ $name }}" class="form-control" rows="{{ $cf->config['rows'] ?? 4 }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif placeholder="{{ $cf->help_text }}">{{ $value }}</textarea>
    @elseif($inputType === 'select')
    @php $opts = $field->resolvedSelectOptions(); @endphp
    {!! Form::select($name, $opts, $value, $selectAttrs) !!}
    @elseif($inputType === 'date')
    <input type="date" name="{{ $name }}" class="form-control" value="{{ $value }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    @elseif($inputType === 'datetime')
    <input type="datetime-local" name="{{ $name }}" class="form-control" value="{{ $value }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    @elseif($inputType === 'number' || $inputType === 'decimal')
    <input type="number" name="{{ $name }}" class="form-control" value="{{ $value }}" step="{{ $inputType === 'decimal' ? '0.01' : '1' }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif placeholder="{{ $cf->help_text }}">
    @elseif($inputType === 'checkbox')
    <div class="form-check mt-2">
        <input type="hidden" name="{{ $name }}" value="0">
        <input type="checkbox" name="{{ $name }}" value="1" class="form-check-input" @if(filter_var($value, FILTER_VALIDATE_BOOLEAN)) checked @endif @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    </div>
    @else
    <input type="text" name="{{ $name }}" class="form-control" value="{{ $value }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif @if($isReadonly) readonly @endif placeholder="{{ $cf->help_text }}">
    @endif
</div>
@elseif($fieldKey === 'condition_images')
@include('bikes._condition_images_field', [
'field' => $field,
'label' => $label,
'required' => $required,
'controlRequired' => $controlRequired,
'colClass' => $colClass,
'groupClass' => $groupClass,
'wrapperId' => $wrapperId,
])
@elseif($fieldKey === 'notes')
{{-- Assign/return modal note → POST as `note`, saved to rider_histories.details only --}}
<div class="{{ $colClass }} form-group {{ $groupClass }}" id="{{ $wrapperId }}" data-assign-field="notes">
    <label for="assign_note">{{ $label }}@if($required)<span class="text-danger">*</span>@endif</label>
    @if($inputType === 'select')
    @php $opts = $field->resolvedSelectOptions(); @endphp
    {!! Form::select('note', $opts, old('note'), array_merge($selectAttrs, ['id' => 'assign_note'])) !!}
    @elseif($inputType === 'textarea')
    <textarea class="form-control" name="note" id="assign_note" rows="3" placeholder="{{ $label }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif>{{ old('note') }}</textarea>
    @elseif($inputType === 'date')
    <input type="date" name="note" id="assign_note" class="form-control" value="{{ old('note') }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    @elseif($inputType === 'datetime')
    <input type="datetime-local" name="note" id="assign_note" class="form-control" value="{{ old('note') }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    @elseif($inputType === 'checkbox')
    <div class="form-check mt-2">
        <input type="hidden" name="note" value="0">
        <input type="checkbox" name="note" value="1" class="form-check-input" id="assign_note" @if(old('note')) checked @endif @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    </div>
    @else
    <input type="{{ in_array($inputType, ['number', 'decimal', 'email', 'url'], true) ? $inputType : 'text' }}" name="note" id="assign_note" class="form-control" value="{{ old('note') }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif placeholder="{{ $label }}">
    @endif
</div>
@elseif($field->usesAssignSpecialRenderer())
@include('bikes._assign_modal_field_special')
@else
<div class="{{ $colClass }} form-group {{ $groupClass }}" id="{{ $wrapperId }}" data-assign-field="{{ $fieldKey }}">
    <label for="assign_{{ $fieldKey }}">{{ $label }}@if($required)<span class="text-danger">*</span>@endif</label>
    @if($inputType === 'select')
    @php $opts = $field->resolvedSelectOptions(); @endphp
    {!! Form::select($fieldKey, $opts, old($fieldKey), array_merge($selectAttrs, ['id' => 'assign_' . $fieldKey])) !!}
    @elseif($inputType === 'textarea')
    <textarea class="form-control" name="{{ $fieldKey }}" id="assign_{{ $fieldKey }}" rows="3" placeholder="{{ $label }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif @if($isReadonly) readonly @endif></textarea>
    @elseif($inputType === 'date')
    @php $dateValue = old($fieldKey, $fieldKey === 'note_date' ? date('Y-m-d') : ''); @endphp
    <input type="date" name="{{ $fieldKey }}" id="assign_{{ $fieldKey }}" class="form-control" value="{{ $dateValue }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif @if($isReadonly) readonly @endif>
    @elseif($inputType === 'datetime')
    <input type="datetime-local" name="{{ $fieldKey }}" id="assign_{{ $fieldKey }}" class="form-control" @if($controlRequired) required @endif @if($groupHidden) disabled @endif @if($isReadonly) readonly @endif>
    @elseif($inputType === 'checkbox')
    <div class="form-check mt-2">
        <input type="hidden" name="{{ $fieldKey }}" value="0">
        <input type="checkbox" name="{{ $fieldKey }}" value="1" class="form-check-input" id="assign_{{ $fieldKey }}" @if($controlRequired) required @endif @if($groupHidden) disabled @endif>
    </div>
    @else
    <input type="{{ in_array($inputType, ['number', 'decimal', 'email', 'url'], true) ? $inputType : 'text' }}" name="{{ $fieldKey }}" id="assign_{{ $fieldKey }}" class="form-control" @if($controlRequired) required @endif @if($groupHidden) disabled @endif @if($isReadonly) readonly @endif>
    @endif
</div>
@endif