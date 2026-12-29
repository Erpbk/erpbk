{!! Form::open(['route' => 'BikeRegistration.store', 'id' => 'formajax', 'class' => 'bike-assign-form']) !!}
<div class="modal-body">
    <input type="hidden" name="rider_id" value="{{ $data->id }}">
    @include('bike_registration.fields', ['bikeRegistration' => null, 'registrationStatuses' => $registrationStatuses])
</div>
<div class="modal-footer">
    <button type="submit" class="btn btn-primary bike-assign-save">Save</button>
</div>
{!! Form::close() !!}
