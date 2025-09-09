<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateInvoiceRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $invoice = $this->route('invoice');
        
        return [
            'type' => ['sometimes', 'in:sale,purchase'],
            'invoice_number' => [
                'sometimes',
                'string',
                'max:150',
                Rule::unique('invoices')->where(function ($query) use ($invoice) {
                    return $query->where('company_id', auth()->user()->company_id)
                                 ->where('type', $this->type ?? $invoice->type);
                })->ignore($invoice->id)
            ],
            'control_number' => ['sometimes', 'nullable', 'string', 'max:150'],
            'invoice_date' => ['sometimes', 'date'],
            'due_date' => ['sometimes', 'nullable', 'date', 'after_or_equal:invoice_date'],
            'customer_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('customers', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'supplier_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('suppliers', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'subtotal' => ['sometimes', 'numeric', 'min:0'],
            'tax_amount' => ['sometimes', 'numeric', 'min:0'],
            'discount_amount' => ['sometimes', 'numeric', 'min:0'],
            'retention_amount' => ['sometimes', 'numeric', 'min:0'],
            'total_amount' => ['sometimes', 'numeric', 'min:0'],
            'status' => ['sometimes', 'in:draft,pending,paid,overdue,cancelled'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'exchange_rate' => ['sometimes', 'numeric', 'min:0.0001'],
            'notes' => ['sometimes', 'nullable', 'string'],
            'payment_terms' => ['sometimes', 'nullable', 'string', 'max:150'],
            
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

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $invoice = $this->route('invoice');
            
            // Validate customer/supplier based on type
            $type = $this->type ?? $invoice->type;
            
            if ($type === 'sale' && !$this->customer_id && !$invoice->customer_id) {
                $validator->errors()->add('customer_id', 'Customer is required for sales invoices.');
            }
            
            if ($type === 'purchase' && !$this->supplier_id && !$invoice->supplier_id) {
                $validator->errors()->add('supplier_id', 'Supplier is required for purchase invoices.');
            }
        });
    }
}