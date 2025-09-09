<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('products', 'code')->ignore($this->product)
            ],
            'name' => ['sometimes', 'string', 'max:150'],
            'description' => ['sometimes', 'nullable', 'string'],
            'type' => ['sometimes', 'in:product,service'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'unit' => ['sometimes', 'string', 'max:50'],
            'sale_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999.99'],
            'cost_price' => ['sometimes', 'numeric', 'min:0', 'max:999999999.99'],
            'tax_category' => ['sometimes', 'in:general,exempt,reduced'],
            'income_account_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'expense_account_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'track_inventory' => ['sometimes', 'boolean'],
            'stock_quantity' => ['sometimes', 'numeric', 'min:0'],
            'minimum_stock' => ['sometimes', 'numeric', 'min:0'],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}