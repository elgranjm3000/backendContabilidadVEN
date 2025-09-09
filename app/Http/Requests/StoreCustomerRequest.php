<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'identification' => ['nullable', 'string', 'max:50'],
            'identification_type' => ['nullable', 'in:rif,ci,passport'],
            'email' => ['nullable', 'email', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'address' => ['nullable', 'string'],
            'city' => ['nullable', 'string', 'max:100'],
            'state' => ['nullable', 'string', 'max:100'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'country' => ['nullable', 'string', 'max:100'],
            'tax_category' => ['sometimes', 'in:general,exempt,reduced'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0', 'max:999999999.99'],
            'is_active' => ['sometimes', 'boolean'],
            'additional_data' => ['nullable', 'array'],
        ];
    }
}