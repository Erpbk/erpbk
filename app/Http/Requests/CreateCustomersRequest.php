<?php

namespace App\Http\Requests;

use App\Models\Customers;
use Illuminate\Foundation\Http\FormRequest;

class CreateCustomersRequest extends FormRequest
{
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
        return Customers::$rules;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(self::normalizeDutyRequirements($this->all()));
    }

    /**
     * @param  array<string, mixed>  $input
     * @return array<string, mixed>
     */
    public static function normalizeDutyRequirements(array $input): array
    {
        foreach (['duty_req_orders', 'duty_req_hours', 'duty_req_mode'] as $key) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $value = is_string($input[$key]) ? trim($input[$key]) : $input[$key];
            $input[$key] = ($value === '' || $value === null) ? null : $value;
        }

        return $input;
    }
}
