<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTaxRetentionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => [
                'nullable',
                'integer',
                Rule::exists('invoices', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'transaction_id' => [
                'nullable',
                'integer',
                Rule::exists('transactions', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'retention_type' => ['required', 'in:iva,islr'],
            'retention_date' => ['required', 'date'],
            'entity_name' => ['required', 'string', 'max:150'],
            'entity_identification' => ['required', 'string', 'max:50'],
            'entity_type' => ['required', 'in:customer,supplier'],
            'base_amount' => ['required', 'numeric', 'min:0'],
            'retention_rate' => ['required', 'numeric', 'min:0', 'max:100'],
            'retention_amount' => ['nullable', 'numeric', 'min:0'],
            'concept' => ['nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'in:pending,declared,paid'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Ensure either invoice_id or transaction_id is provided, but not both
            if ($this->invoice_id && $this->transaction_id) {
                $validator->errors()->add('invoice_id', 'Cannot specify both invoice and transaction.');
            }

            if (!$this->invoice_id && !$this->transaction_id) {
                $validator->errors()->add('invoice_id', 'Must specify either invoice or transaction.');
            }

            // Validate retention amount calculation if provided
            if ($this->retention_amount && $this->base_amount && $this->retention_rate) {
                $calculatedAmount = ($this->base_amount * $this->retention_rate) / 100;
                if (abs($this->retention_amount - $calculatedAmount) > 0.01) {
                    $validator->errors()->add('retention_amount', 'Retention amount does not match calculated amount.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'retention_type.in' => 'Retention type must be IVA or ISLR.',
            'entity_type.in' => 'Entity type must be customer or supplier.',
            'retention_rate.max' => 'Retention rate cannot exceed 100%.',
        ];
    }
}