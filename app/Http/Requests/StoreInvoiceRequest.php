<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:sale,purchase'],
            'invoice_number' => [
                'required',
                'string',
                'max:150',
                Rule::unique('invoices')->where(function ($query) {
                    return $query->where('company_id', auth()->user()->company_id)
                                 ->where('type', $this->type);
                })
            ],
            'control_number' => ['nullable', 'string', 'max:150'],
            'invoice_date' => ['required', 'date'],
            'due_date' => ['nullable', 'date', 'after_or_equal:invoice_date'],
            'customer_id' => [
                'required_if:type,sale',
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'supplier_id' => [
                'required_if:type,purchase',
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'subtotal' => ['required', 'numeric', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'min:0'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'retention_amount' => ['sometimes', 'numeric', 'min:0'],
            'total_amount' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', 'in:draft,pending,paid,overdue,cancelled'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'exchange_rate' => ['sometimes', 'numeric', 'min:0.0001'],
            'notes' => ['nullable', 'string'],
            'payment_terms' => ['nullable', 'string', 'max:150'],
            
            // Invoice details
            'details' => ['sometimes', 'array'],
            'details.*.product_code' => ['nullable', 'string', 'max:50'],
            'details.*.description' => ['required', 'string', 'max:500'],
            'details.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'details.*.unit' => ['sometimes', 'string', 'max:50'],
            'details.*.unit_price' => ['required', 'numeric', 'min:0'],
            'details.*.discount_percentage' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'details.*.tax_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required_if' => 'Customer is required for sales invoices.',
            'supplier_id.required_if' => 'Supplier is required for purchase invoices.',
            'invoice_number.unique' => 'This invoice number already exists for this type.',
        ];
    }
}