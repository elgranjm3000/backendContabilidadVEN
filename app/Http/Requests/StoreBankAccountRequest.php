<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'bank_name' => ['required', 'string', 'max:150'],
            'account_number' => [
                'required',
                'string',
                'max:50',
                Rule::unique('bank_accounts')->where('company_id', auth()->user()->company_id)
            ],
            'account_type' => ['required', 'string', 'max:50'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'opening_balance' => ['sometimes', 'numeric'],
            'opening_date' => ['required', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'bank_details' => ['nullable', 'array'],
            'bank_details.routing_number' => ['nullable', 'string', 'max:50'],
            'bank_details.swift_code' => ['nullable', 'string', 'max:20'],
            'bank_details.branch' => ['nullable', 'string', 'max:100'],
            'bank_details.contact_phone' => ['nullable', 'string', 'max:50'],
            'bank_details.contact_email' => ['nullable', 'email', 'max:150'],
        ];
    }

    public function messages(): array
    {
        return [
            'account_number.unique' => 'This account number already exists for your company.',
            'currency.size' => 'Currency must be exactly 3 characters (e.g., VES, USD).',
        ];
    }
}