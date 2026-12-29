@include('bikes.partials.assign_modal_styles')
<form action="{{ route('bikes.change_project', $bike->id) }}" method="post" id="formajax" class="bike-assign-form">
    @csrf
    <input type="hidden" name="bike_id" value="{{ $bike->id }}">
    <div class="bike-assign-fields">
        <div class="form-group bike-assign-span">
            <label for="change_project_customer_id">Project <span class="text-danger">*</span></label>
            {!! Form::select(
                'customer_id',
                $projects,
                $currentProjectId,
                ['class' => 'form-select select2', 'id' => 'change_project_customer_id', 'required' => true]
            ) !!}
            <small class="bike-assign-hint">Select the project this vehicle assignment should move to.</small>
        </div>
        <div class="form-group bike-assign-span">
            <label for="change_project_date">Change Date <span class="text-danger">*</span></label>
            <input
                type="date"
                name="change_date"
                id="change_project_date"
                class="form-control"
                value="{{ old('change_date', $defaultChangeDate) }}"
                required
            >
        </div>
    </div>
    <div class="bike-assign-actions">
        <button type="submit" class="btn btn-primary bike-assign-save">Save</button>
    </div>
</form>

<script>
(function () {
    var form = document.getElementById('formajax');
    if (!form || !window.jQuery || !jQuery.fn.select2) {
        return;
    }
    var $el = jQuery(form).find('#change_project_customer_id');
    if ($el.hasClass('select2-hidden-accessible')) {
        $el.select2('destroy');
    }
    $el.select2({
        width: '100%',
        allowClear: false,
        dropdownParent: jQuery('#modalTopbody').length ? jQuery('#modalTopbody') : $el.closest('.modal')
    });
})();
</script>
