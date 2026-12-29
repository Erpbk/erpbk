@php
$fieldsByCategory = $fieldsByCategory ?? \App\Models\BikeCustomField::fieldsByCategoryForForm();
$hiddenFieldKeys = [
'company_id',
'current_km',
'maintanence_km',
'maintenance_km',
'previous_km',
'customer_id',
'rider_id',
'bike_owner',
];
$useDynamicFields = is_array($fieldsByCategory) && count($fieldsByCategory) > 0;
$bikeVehicleModelsUrl = route('bikes.vehicle-models', ['company_slug' => request()->route('company_slug') ?? session('company_slug')]);
@endphp

<meta name="bike-vehicle-models-url" content="{{ $bikeVehicleModelsUrl }}">
<script src="{{ asset('js/modal_custom.js') }}"></script>

@include('bikes.partials.field_card_styles')

@if ($useDynamicFields)
{{-- One card per category, stacked (same pattern as riders) --}}
<div class="bike-info-section bike-form-layout">
@foreach($fieldsByCategory as $group)
@php
    $rfpGroupVisible = collect($group->fields)->contains(function ($item) use ($hiddenFieldKeys) {
        if (($item->kind ?? '') === 'fixed' && in_array((string) ($item->field_key ?? ''), $hiddenFieldKeys, true)) {
            return false;
        }
        $fn = ($item->kind ?? '') === 'fixed' ? $item->field_key : ('cf_' . $item->field->id);
        return field_visible('bike', (string) $fn);
    });
@endphp
@if($rfpGroupVisible)
<div class="col-12 bike-info-group">
<div class="card mb-4">
    <div class="card-header bike-category-header">
        <b>{{ $group->category->label }}</b>
    </div>
    <div class="card-body">
        <div class="bike-info-fields">
            @php
            $isNoteOrDetailField = function ($item) {
            $key = strtolower((string) ($item->field_key ?? ''));
            $label = strtolower((string) ($item->kind === 'fixed' ? ($item->label ?? '') : ($item->field->label ?? '')));
            return str_contains($key, 'note')
            || str_contains($key, 'detail')
            || str_contains($label, 'note')
            || str_contains($label, 'detail');
            };

            $visibleGroupFields = collect($group->fields)->filter(function ($item) use ($hiddenFieldKeys) {
            if (($item->kind ?? '') !== 'fixed') {
            return true;
            }
            return !in_array((string) ($item->field_key ?? ''), $hiddenFieldKeys, true);
            });
            $regularFields = $visibleGroupFields->filter(fn ($item) => !$isNoteOrDetailField($item));
            $noteFields = $visibleGroupFields->filter(fn ($item) => $isNoteOrDetailField($item));
            @endphp

            @foreach($regularFields as $item)
            @include('bikes._form_field', ['item' => $item, 'fullWidth' => false])
            @endforeach

            @foreach($noteFields as $item)
            @include('bikes._form_field', ['item' => $item, 'fullWidth' => true])
            @endforeach
        </div>
    </div>
</div>
</div>
@endif
@endforeach
</div>
@else
<div class="alert alert-warning mb-0">
    No fields assigned in Bike Settings. Configure categories and fields under Settings Panel → Bike Settings.
</div>
@endif


<script>
    (function() {
        function getBikeFormRoot(scope) {
            if (scope && scope.nodeType === 1) {
                if (scope.id === 'formajax') {
                    return scope;
                }
                var nested = scope.querySelector('#formajax');
                if (nested) {
                    return nested;
                }
                if (scope.querySelector && scope.querySelector('select')) {
                    return scope;
                }
            }
            return document.getElementById('formajax') || document;
        }

        function initBikeFormSelect2(scope) {
            if (!window.jQuery || !window.jQuery.fn || !window.jQuery.fn.select2) {
                return;
            }

            var $ = window.jQuery;
            var $root = $(getBikeFormRoot(scope));
            if (!$root.length) {
                return;
            }
            if ($root.is('[data-bike-assign-modal]')) {
                return;
            }

            $root.find('select').each(function() {
                var $el = $(this);
                if ($el.prop('disabled') || $el.closest('.hidden-field').length) {
                    return;
                }
                $el.addClass('select2');

                var $modalParent = $el.closest('.modal, .offcanvas');
                var emptyOptionText = $.trim($el.find('option[value=""]').first().text());
                var options = {
                    width: '100%',
                    allowClear: true,
                    placeholder: emptyOptionText || $el.data('placeholder') || 'Select'
                };

                if ($modalParent.length) {
                    options.dropdownParent = $modalParent;
                } else if ($root.is('#formajax')) {
                    options.dropdownParent = $root;
                }

                if ($el.data('select2')) {
                    $el.select2('destroy');
                }
                $el.select2(options);
            });
        }

        function selectedVehicleTypeValue(vehicleTypeEl) {
            if (!vehicleTypeEl) return '';
            var selectedOption = vehicleTypeEl.options[vehicleTypeEl.selectedIndex];
            var value = (vehicleTypeEl.value || '').trim();
            if (value) return value;
            return selectedOption ? (selectedOption.text || '').trim() : '';
        }

        function toggleCyclistFields() {
            var vehicleTypeEl = document.getElementById('vehicle_type');
            if (!vehicleTypeEl) return;

            var selected = selectedVehicleTypeValue(vehicleTypeEl).toLowerCase();
            var isCycle = selected === 'cycle';
            var cyclistOnlyHiddenEls = document.querySelectorAll('.hide-if-cyclist');

            cyclistOnlyHiddenEls.forEach(function(el) {
                el.style.display = isCycle ? 'none' : '';
            });
        }

        function bikeVehicleModelsUrl() {
            var meta = document.querySelector('meta[name="bike-vehicle-models-url"]');
            if (meta && meta.content) return meta.content;
            var companySlug = (window.companySlug || '').replace(/^\/+|\/+$/g, '');
            if (companySlug) {
                return '/' + companySlug + '/bikes/vehicle-models';
            }
            return '/bikes/vehicle-models';
        }

        function populateModelTypeOptions(models, selectedName) {
            var modelEl = document.getElementById('model_type');
            if (!modelEl) return;

            var previous = selectedName || modelEl.value || '';
            while (modelEl.options.length) {
                modelEl.remove(0);
            }
            var placeholder = document.createElement('option');
            placeholder.value = '';
            placeholder.textContent = 'Select Model';
            modelEl.appendChild(placeholder);

            (models || []).forEach(function(row) {
                var opt = document.createElement('option');
                opt.value = row.name;
                opt.textContent = row.name;
                if (previous && String(previous) === String(row.name)) {
                    opt.selected = true;
                }
                modelEl.appendChild(opt);
            });

            if (window.jQuery && jQuery(modelEl).data('select2')) {
                jQuery(modelEl).trigger('change.select2');
            }
        }

        function refreshModelTypeOptions(preserveSelection) {
            var vehicleTypeEl = document.getElementById('vehicle_type');
            var modelEl = document.getElementById('model_type');
            if (!vehicleTypeEl || !modelEl) return;

            var vehicleType = selectedVehicleTypeValue(vehicleTypeEl);
            var keep = preserveSelection ? (modelEl.value || '') : '';
            if (!vehicleType) {
                populateModelTypeOptions([], '');
                return;
            }

            var url = bikeVehicleModelsUrl() + '?vehicle_type=' + encodeURIComponent(vehicleType);
            fetch(url, {
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                credentials: 'same-origin'
            }).then(function(res) {
                return res.ok ? res.json() : [];
            }).then(function(data) {
                populateModelTypeOptions(Array.isArray(data) ? data : (data.models || []), keep);
            }).catch(function() {
                populateModelTypeOptions([], keep);
            });
        }

        function bindCyclistToggle() {
            var vehicleTypeEl = document.getElementById('vehicle_type');
            if (!vehicleTypeEl || vehicleTypeEl.dataset.cyclistToggleBound === '1') {
                return;
            }
            vehicleTypeEl.dataset.cyclistToggleBound = '1';
            vehicleTypeEl.addEventListener('change', function() {
                toggleCyclistFields();
                refreshModelTypeOptions(false);
            });
            if (window.jQuery) {
                jQuery(vehicleTypeEl).on('change.select2', function() {
                    toggleCyclistFields();
                    refreshModelTypeOptions(false);
                });
            }
        }

        function bootBikeForm(scope) {
            toggleCyclistFields();
            bindCyclistToggle();
            initBikeFormSelect2(scope);
            refreshModelTypeOptions(true);
        }

        window.initBikeFormSelect2 = initBikeFormSelect2;

        bootBikeForm();

        document.addEventListener('DOMContentLoaded', function() {
            bootBikeForm();
        });

        document.addEventListener('shown.bs.modal', function(e) {
            if (e.target && e.target.querySelector('#formajax')) {
                bootBikeForm(e.target);
            }
        });
        document.addEventListener('shown.bs.offcanvas', function(e) {
            if (e.target && e.target.querySelector('#formajax')) {
                bootBikeForm(e.target);
            }
        });
    })();
</script>