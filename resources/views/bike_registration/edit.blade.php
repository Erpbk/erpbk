{!! Form::model($bikeRegistration, ['route' => ['BikeRegistration.update'], 'method' => 'post', 'class' => 'bike-assign-form']) !!}
<input type="hidden" name="id" value="{{ $bikeRegistration->id }}">
<div class="modal-body">
    @include('bike_registration.fields', ['bikeRegistration' => $bikeRegistration, 'registrationStatuses' => $registrationStatuses])
</div>
<div class="modal-footer">
    <button type="submit" class="btn btn-primary bike-assign-save">Save</button>
</div>
{!! Form::close() !!}
