<?php

namespace App\Http\Requests;

use App\Models\Customers;
use Illuminate\Foundation\Http\FormRequest;

class UpdateCustomersRequest extends FormRequest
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
        $this->merge(CreateCustomersRequest::normalizeDutyRequirements($this->all()));
    }
}
