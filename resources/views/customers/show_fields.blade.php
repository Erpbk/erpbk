@php $vf = static fn (string $f): bool => field_visible('customer', $f); @endphp
@if($vf('name'))
<x-entity-info-field label="Project Name" :value="$customers->name" />
@endif
@if($vf('company_name'))
<x-entity-info-field label="Company Name" :value="$customers->company_name" />
@endif
@if($vf('company_email'))
<x-entity-info-field label="Company Email" :value="$customers->company_email" />
@endif
@if($vf('contact_number'))
<x-entity-info-field label="Contact Number" :value="$customers->contact_number" />
@endif
@if($vf('address'))
<x-entity-info-field label="Address" :value="$customers->address" />
@endif
@if($vf('tax_number'))
<x-entity-info-field label="TRN" :value="$customers->tax_number" />
@endif
@if($vf('tax_percentage'))
<x-entity-info-field label="Tax %" :value="$customers->tax_percentage" />
@endif
@if($vf('status'))
<x-entity-info-field label="Status" :value="((int) $customers->status === 1) ? 'Active' : 'Inactive'" />
@endif
@if($vf('duty_req_orders') || $vf('duty_req_hours') || $vf('duty_req_mode'))
@php
    $reqLines = [];
    if ($vf('duty_req_orders')) {
        $reqLines[] = 'Orders: '.($customers->dutyReqOrdersDisplay() ?? '—');
    }
    if ($vf('duty_req_hours')) {
        $reqLines[] = 'Hours: '.($customers->dutyReqHoursDisplay() ?? '—');
    }
    if ($vf('duty_req_mode')) {
        $reqLines[] = 'Valid Day: '.($customers->dutyReqModeLabel() ?? '—');
    }
    $reqHtml = implode('<br>', array_map('e', $reqLines));
@endphp
<x-entity-info-field label="Requirements" :value="$reqHtml" :html="true" />
@endif
@if($vf('customer_note'))
<x-entity-info-field :label="$customers->resolvedCustomerNoteLabel()" :value="$customers->customer_note" />
@endif
@if($vf('terms_and_conditions'))
<x-entity-info-field :label="$customers->resolvedTermsAndConditionsLabel()" :value="$customers->terms_and_conditions" />
@endif
