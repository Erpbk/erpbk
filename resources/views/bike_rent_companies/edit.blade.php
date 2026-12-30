{!! Form::model($bikeRentCompany, ['route' => ['bikeRentCompanies.update', $bikeRentCompany->id], 'method' => 'patch','id'=>'formajax', 'class' => 'bike-assign-form']) !!}

<div class="card-body">
    @include('bike_rent_companies.fields')
</div>

<div class="action-btn">
    <button type="button" class="btn btn-default" data-bs-dismiss="modal">Cancel</button>
    {!! Form::submit('Save', ['class' => 'btn btn-primary']) !!}
</div>

{!! Form::close() !!}
