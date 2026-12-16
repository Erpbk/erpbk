<?php

namespace App\Http\Requests;

use App\Models\Bikes;
use App\Models\BikeCustomField;
use App\Models\LeasingCompanies;
use App\Support\BikeVehicleTypes;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateBikesRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        $v = $this->input('leased_return_company_id');
        if ($v === '' || $v === null) {
            $merge['leased_return_company_id'] = null;
        }
        foreach (['vehicle_type', 'model_type'] as $key) {
            if ($this->exists($key) && trim((string) $this->input($key)) === '') {
                $merge[$key] = null;
            }
        }
        if ($merge !== []) {
            $this->merge($merge);
        }
    }

    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize()
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array
     */
    public function rules()
    {
        $rules = Bikes::$rules;

        $bikeColumns = array_flip(Schema::getColumnListing('bikes'));

        if (!isset($bikeColumns['leased_return_company_id'])) {
            unset($rules['leased_return_company_id']);
        }

        $normalizePresenceRule = function ($rule, bool $required) {
            if (is_array($rule)) {
                $tokens = array_values(array_filter($rule, function ($item) {
                    return !is_string($item) || ($item !== 'required' && $item !== 'nullable');
                }));
                array_unshift($tokens, $required ? 'required' : 'nullable');
                return $tokens;
            }

            $tokens = array_values(array_filter(explode('|', (string) $rule), function ($item) {
                return $item !== '' && $item !== 'required' && $item !== 'nullable';
            }));

            array_unshift($tokens, $required ? 'required' : 'nullable');
            return implode('|', $tokens);
        };

        $fixedKeys = BikeCustomField::allFixedFieldKeys();

        foreach ($fixedKeys as $fieldKey) {
            if (!isset($bikeColumns[$fieldKey])) {
                continue;
            }

            // Required comes only from Role Field Permissions (not Module Settings / hardcoded specs).
            $isRequired = \App\Support\RoleFieldAccess::isRequired('bike', $fieldKey)
                && \App\Support\RoleFieldAccess::canEdit('bike', $fieldKey)
                && \App\Support\RoleFieldAccess::canView('bike', $fieldKey);

            $baseRule = $rules[$fieldKey] ?? 'nullable';
            $rules[$fieldKey] = $normalizePresenceRule($baseRule, $isRequired);
        }

        BikeCustomField::query()
            ->get(['id'])
            ->each(function ($field) use (&$rules) {
                $cfName = 'cf_' . $field->id;
                if (\App\Support\RoleFieldAccess::isRequired('bike', $cfName)
                    && \App\Support\RoleFieldAccess::canEdit('bike', $cfName)
                    && \App\Support\RoleFieldAccess::canView('bike', $cfName)) {
                    $rules['custom_field_values.' . $field->id] = 'required';
                }
            });

        // Bike-specific: Cycle vehicle type disables some required fields
        if (BikeVehicleTypes::isCycle($this->input('vehicle_type'))) {
            foreach (['bike_code', 'chassis_number', 'engine', 'model_type', 'policy_no'] as $key) {
                if (isset($rules[$key])) {
                    $rules[$key] = $normalizePresenceRule($rules[$key], false);
                }
            }
        }

        $rules['vehicle_type'] = [
            Rule::requiredIf(fn () => \App\Support\RoleFieldAccess::isRequired('bike', 'vehicle_type')
                && \App\Support\RoleFieldAccess::canEdit('bike', 'vehicle_type')
                && \App\Support\RoleFieldAccess::canView('bike', 'vehicle_type')),
            'nullable',
            'string',
            Rule::in(BikeVehicleTypes::keys()),
        ];

        $rules['model_type'] = ['nullable', 'string', 'max:255'];

        // bike_owner is derived from company select; never required from the form.
        $rules['bike_owner'] = 'nullable|string|in:Owned,Leased';

        return $rules;
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->exists('company')) {
                $company = $this->input('company');
                if ($company !== null && $company !== '' && $company !== 'own') {
                    if (! LeasingCompanies::whereKey($company)->exists()) {
                        $validator->errors()->add('company', 'Selected company is invalid.');
                    }
                }
            }

            $vehicleType = trim((string) $this->input('vehicle_type'));
            $modelType = trim((string) $this->input('model_type'));

            if ($vehicleType !== '' && ! BikeVehicleTypes::isValid($vehicleType)) {
                $validator->errors()->add('vehicle_type', 'Selected vehicle type is invalid.');
            }

            if (BikeVehicleTypes::isCycle($vehicleType)) {
                return;
            }

            if ($modelType !== '' && $vehicleType !== '' && ! BikeVehicleTypes::modelExistsForType($modelType, $vehicleType)) {
                // Grandfather unchanged legacy free-text model already on the bike row.
                $bikeParam = $this->route('bike') ?? $this->route('id');
                $bikeId = is_object($bikeParam) ? ($bikeParam->id ?? null) : $bikeParam;
                $existing = $bikeId
                    ? Bikes::query()->whereKey($bikeId)->value('model_type')
                    : null;
                $unchangedLegacy = $existing !== null
                    && strcasecmp(trim((string) $existing), $modelType) === 0
                    && ! BikeVehicleTypes::isCategoryLabel($modelType);

                if (! $unchangedLegacy) {
                    $validator->errors()->add('model_type', 'Selected model is invalid for this vehicle type.');
                }
            }
        });
    }
}
