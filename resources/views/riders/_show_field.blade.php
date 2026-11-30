@php
$spec = [];
if ($item->kind === 'fixed') {
if($item->field_key === 'branch_id') {
$value = $rider->branch ? trim($rider->branch->name . ($rider->branch->code ? ' (' . $rider->branch->code . ')' : '')) : null;
} else {
$value = $rider->{$item->field_key} ?? null;
}
$spec = $item->spec ?? [];
} else {
$cfValues = is_array($rider->custom_field_values ?? null) ? $rider->custom_field_values : [];
$value = $cfValues[$item->field->id] ?? $item->field->default_value ?? null;
}
$displayValue = $value;
if ($value !== null && $value !== '') {
if ($item->kind === 'fixed' && in_array($spec['type'] ?? '', ['date', 'datetime'], true)) {
try {
$displayValue = \App\Helpers\General::DateFormat($value);
} catch (\Throwable $e) {
$displayValue = $value;
}
} elseif ($item->kind === 'custom') {
if (in_array($item->field->data_type ?? '', ['date', 'datetime'], true)) {
try {
$displayValue = \App\Helpers\General::DateFormat($value);
} catch (\Throwable $e) {
$displayValue = $value;
}
} elseif (($item->field->data_type ?? '') === 'checkbox') {
$displayValue = filter_var($value, FILTER_VALIDATE_BOOLEAN) ? 'Yes' : 'No';
}
} elseif ($item->kind === 'fixed' && ($spec['type'] ?? '') === 'checkbox') {
$displayValue = ($value == 1 || $value === true) ? 'Yes' : 'No';
}
} else {
$displayValue = '—';
}
if ($item->kind === 'fixed' && ($spec['type'] ?? '') === 'select' && $value !== null && $value !== '') {
$dropdown = $spec['dropdown'] ?? '';
if ($dropdown === 'countries' && $rider->country) {
$displayValue = $rider->country->name;
} elseif ($dropdown === 'vendors' && $rider->vendor) {
$displayValue = $rider->vendor->name;
} elseif ($dropdown === 'recruiters' && $rider->recruiter) {
$displayValue = $rider->recruiter->name;
}
}
$rfpField = $item->kind === 'fixed' ? $item->field_key : ('cf_' . $item->field->id);
$docRider = $rider ?? $riders ?? null;
$expiryBadge = ($item->kind === 'fixed' && $docRider instanceof \App\Models\Riders)
  ? \App\Support\RiderDocumentReplacement::expiryBadgeForField($docRider, (string) ($item->field_key ?? ''), $value)
  : null;
$fieldType = $item->kind === 'fixed'
  ? (string) ($spec['type'] ?? 'text')
  : (string) ($item->field->data_type ?? 'text');
$fieldLabel = (string) ($item->kind === 'fixed' ? ($item->label ?? '') : ($item->field->label ?? ''));
$fieldKeyLower = strtolower((string) ($item->kind === 'fixed' ? ($item->field_key ?? '') : ''));
$labelLower = strtolower($fieldLabel);
$isReferenceField = $fieldKeyLower === 'rider_reference'
  || str_contains($fieldKeyLower, 'rider_reference')
  || str_contains($labelLower, 'reference of rider')
  || $labelLower === 'reference rider'
  || $labelLower === 'rider reference';
$plainLength = mb_strlen(trim(strip_tags((string) $displayValue)));
$isMultiline = $isReferenceField
  || in_array($fieldType, ['textarea', 'text_area', 'longtext'], true)
  || $plainLength > 64;
$fieldClasses = 'rider-info-field';
if ($isMultiline) {
  $fieldClasses .= ' is-multiline';
}
if ($isReferenceField) {
  $fieldClasses .= ' is-full-row';
}
@endphp
@if (field_visible('rider', (string) $rfpField))
<div class="{{ $fieldClasses }}">
  <label>{{ $fieldLabel }}</label>
  <div class="rider-info-field-value">
    @if ($expiryBadge)
      @php
        $expiryStatus = $expiryBadge['status'] ?? 'none';
        $expiryText = $expiryBadge['text']
          ?? (! empty($expiryBadge['expiry']) ? \App\Helpers\General::DateFormat($expiryBadge['expiry']) : ($displayValue ?? '—'));
        $isExpiredPill = in_array($expiryStatus, ['expired', 'critical', 'expiring', 'warning', 'bad'], true);
        // Demo parity: valid = green pill, anything due/expired = blinking red pill
        if (! empty($expiryBadge['expiry'])) {
          try {
            $daysLeft = now()->startOfDay()->diffInDays(\Carbon\Carbon::parse($expiryBadge['expiry']), false);
            $isExpiredPill = $daysLeft <= 60;
          } catch (\Throwable $e) {
            // keep prior status
          }
        }
      @endphp
      <span class="{{ $isExpiredPill ? 'exp-bad' : 'exp-ok' }}">{{ $expiryText }}</span>
    @else
      <span>{{ $displayValue }}</span>
    @endif
  </div>
</div>
@endif
