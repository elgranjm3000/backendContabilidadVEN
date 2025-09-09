<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'tax_type' => ['required', 'in:iva,islr,igtf,municipal'],
            'rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'concept' => ['nullable', 'string', 'max:200'],
            'description' => ['nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['nullable', 'date'],
            'effective_until' => ['nullable', 'date', 'after:effective_from'],
        ];
    }

    public function messages(): array
    {
        return [
            'tax_type.in' => 'Tax type must be one of: IVA, ISLR, IGTF, Municipal.',
            'rate.max' => 'Tax rate cannot exceed 100%.',
            'effective_until.after' => 'Effective until date must be after effective from date.',
        ];
    }
}