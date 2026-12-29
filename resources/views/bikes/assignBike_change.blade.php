@php
$bike = \App\Models\Bikes::find($id);
$vehicleTypeName = $bike->vehicle_type ?? '';
if ($bike && $bike->vehicle_type) {
    if (\App\Support\BikeVehicleTypes::isValid((string) $bike->vehicle_type)) {
        $vehicleTypeName = \App\Support\BikeVehicleTypes::types()[(string) $bike->vehicle_type] ?? (string) $bike->vehicle_type;
    } elseif (ctype_digit((string) $bike->vehicle_type)) {
        $vehicleModel = \App\Models\VehicleModels::query()->withoutGlobalScope('company')->find($bike->vehicle_type);
        if ($vehicleModel && ! empty($vehicleModel->vehicle_type)) {
            $vehicleTypeName = (string) $vehicleModel->vehicle_type;
        } elseif ($vehicleModel && ! empty($vehicleModel->name)) {
            $vehicleTypeName = (string) $vehicleModel->name;
        }
    }
}
if ($bike && ! empty($bike->model_type)) {
    $vehicleTypeName = trim($vehicleTypeName . ($vehicleTypeName !== '' ? ' · ' : '') . $bike->model_type);
}
$rider = null;
$company = null;
if ($bike && $bike->rider_id) {
$rider = $bike->rider;
}
if ($bike && $bike->rental_company_id) {
$company = $bike->rentalCompany;
}


$assignFields = $assignFields ?? \App\Models\BikeCustomField::assignModalFields('change');
$inlineFields = $assignFields->filter(function ($f) {
if (in_array($f->field_key ?? '', ['notes', 'condition_images'], true)) {
return false;
}
if ($f->kind === 'custom' && ($f->resolvedInputSpec()['type'] ?? '') === 'textarea') {
return false;
}

return true;
});
$wideFields = $assignFields->filter(function ($f) {
if (in_array($f->field_key ?? '', ['notes', 'condition_images'], true)) {
return true;
}
if ($f->kind === 'custom' && ($f->resolvedInputSpec()['type'] ?? '') === 'textarea') {
return true;
}

return false;
});
@endphp

<script src="{{ asset('js/modal_custom.js') }}"></script>
@include('bikes.partials.assign_modal_styles')
<form action="{{ route('bikes.assignrider', $id) }}" method="post" id="formajax" class="bike-assign-form" enctype="multipart/form-data">
    @csrf
    <input type="hidden" name="bike_id" value="{{ $id }}" />

    @php
    $photoField = $wideFields->first(fn ($f) => ($f->field_key ?? '') === 'condition_images');
    $otherWideFields = $wideFields->reject(fn ($f) => ($f->field_key ?? '') === 'condition_images');
    @endphp
    @if($rider)
    <div class="form-group bike-assign-identity">
        <label>Rider</label>
        <input type="text" name="rider" class="form-control" readonly value="{{ $rider->rider_id . '-' . $rider->name }}" title="{{ $rider->rider_id . '-' . $rider->name }}">
    </div>
    @endif
    @if($company)
    <div class="form-group bike-assign-identity">
        <label>{{ $company->assignmentHistoryLabel() }}</label>
        <input type="text" class="form-control" readonly value="{{ $company->name ?? 'N/A' }}">
    </div>
    @endif
    <div class="bike-assign-layout{{ $photoField ? '' : ' is-single' }}">
        <div class="bike-assign-fields">
            @if($rider)
            <div class="form-group">
                <label>Project</label>
                <input type="text" name="customer_id" class="form-control" readonly value="{{ App\Models\Customers::find($bike->customer_id)->name ?? 'N/A' }}">
            </div>
            @endif

            @foreach($inlineFields as $field)
            @include('bikes._assign_modal_field', [
            'field' => $field,
            'assignContext' => 'change',
            'bike' => $bike,
            'rider' => $rider,
            ])
            @endforeach

            @foreach($otherWideFields as $field)
            @include('bikes._assign_modal_field', [
            'field' => $field,
            'assignContext' => 'change',
            'bike' => $bike,
            'rider' => $rider,
            'colClassOverride' => 'col-md-12',
            ])
            @endforeach
        </div>

        @if($photoField)
        <div class="bike-assign-upload">
            @include('bikes._assign_modal_field', [
            'field' => $photoField,
            'assignContext' => 'change',
            'bike' => $bike,
            'rider' => $rider,
            'colClassOverride' => 'col-md-12',
            ])
        </div>
        @endif
    </div>

    <div class="bike-assign-actions">
        <button type="submit" class="btn btn-primary bike-assign-save">Save</button>
    </div>
</form>

<style>
    .hidden-field {
        display: none !important;
    }
</style>

<script>
    var vehicleTypeName = @json($vehicleTypeName);

    $(document).ready(function() {
        $('.select2').select2({
            allowClear: true,
            dropdownParent: $('#modalTopbody')
        });
        @if(($presetWarehouse ?? '') === 'Total Loss')
        $('#warehouse').val('Total Loss').trigger('change');
        @endif
    });
</script>