<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'identification' => ['sometimes', 'nullable', 'string', 'max:50'],
            'identification_type' => ['sometimes', 'nullable', 'in:rif,ci,passport'],
            'email' => ['sometimes', 'nullable', 'email', 'max:150'],
            'phone' => ['sometimes', 'nullable', 'string', 'max:50'],
            'address' => ['sometimes', 'nullable', 'string'],
            'city' => ['sometimes', 'nullable', 'string', 'max:100'],
            'state' => ['sometimes', 'nullable', 'string', 'max:100'],
            'postal_code' => ['sometimes', 'nullable', 'string', 'max:20'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'supplier_type' => ['sometimes', 'in:goods,services,both'],
            'is_retention_agent' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'additional_data' => ['sometimes', 'nullable', 'array'],
        ];
    }
}