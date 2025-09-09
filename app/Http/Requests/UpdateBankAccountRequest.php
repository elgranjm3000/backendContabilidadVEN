<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// UpdateBankAccountRequest
class UpdateBankAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bankAccount = $this->route('bankAccount');
        
        return [
            'account_id' => [
                'sometimes',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'bank_name' => ['sometimes', 'string', 'max:150'],
            'account_number' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('bank_accounts')->where('company_id', auth()->user()->company_id)->ignore($bankAccount->id)
            ],
            'account_type' => ['sometimes', 'string', 'max:50'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'opening_balance' => ['sometimes', 'numeric'],
            'opening_date' => ['sometimes', 'date'],
            'is_active' => ['sometimes', 'boolean'],
            'bank_details' => ['sometimes', 'nullable', 'array'],
        ];
    }
}

// UpdateTaxRateRequest
class UpdateTaxRateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'string', 'max:150'],
            'tax_type' => ['sometimes', 'in:iva,islr,igtf,municipal'],
            'rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'category' => ['sometimes', 'nullable', 'string', 'max:100'],
            'concept' => ['sometimes', 'nullable', 'string', 'max:200'],
            'description' => ['sometimes', 'nullable', 'string'],
            'is_active' => ['sometimes', 'boolean'],
            'effective_from' => ['sometimes', 'nullable', 'date'],
            'effective_until' => ['sometimes', 'nullable', 'date', 'after:effective_from'],
        ];
    }
}

// UpdateTaxRetentionRequest
class UpdateTaxRetentionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'invoice_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('invoices', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'transaction_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('transactions', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'retention_type' => ['sometimes', 'in:iva,islr'],
            'retention_date' => ['sometimes', 'date'],
            'entity_name' => ['sometimes', 'string', 'max:150'],
            'entity_identification' => ['sometimes', 'string', 'max:50'],
            'entity_type' => ['sometimes', 'in:customer,supplier'],
            'base_amount' => ['sometimes', 'numeric', 'min:0'],
            'retention_rate' => ['sometimes', 'numeric', 'min:0', 'max:100'],
            'retention_amount' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'concept' => ['sometimes', 'nullable', 'string', 'max:200'],
            'status' => ['sometimes', 'in:pending,declared,paid'],
        ];
    }
}

// UpdatePaymentMethodRequest
class UpdatePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $paymentMethod = $this->route('paymentMethod');
        
        return [
            'name' => [
                'sometimes',
                'string',
                'max:150',
                Rule::unique('payment_methods')->where('company_id', auth()->user()->company_id)->ignore($paymentMethod->id)
            ],
            'type' => ['sometimes', 'in:cash,bank_transfer,check,credit_card,debit_card,digital_wallet,crypto'],
            'account_id' => [
                'sometimes',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'requires_reference' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'configuration' => ['sometimes', 'nullable', 'array'],
        ];
    }
}

// UpdateAccountRequest
class UpdateAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $account = $this->route('account');
        
        return [
            'code' => [
                'sometimes',
                'string',
                'max:50',
                Rule::unique('accounts')->where('company_id', auth()->user()->company_id)->ignore($account->id)
            ],
            'name' => ['sometimes', 'string', 'max:150'],
            'type' => ['sometimes', 'in:asset,liability,equity,income,expense'],
            'parent_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['sometimes', 'nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            $account = $this->route('account');
            
            if ($this->parent_id) {
                // Prevent circular reference
                if ($this->parent_id == $account->id) {
                    $validator->errors()->add('parent_id', 'Account cannot be its own parent.');
                }
                
                $parent = \App\Models\Account::find($this->parent_id);
                if ($parent && isset($this->type) && $parent->type !== $this->type) {
                    $validator->errors()->add('type', 'Account type must match parent account type.');
                }
            }
        });
    }
}

// UpdateTransactionRequest
class UpdateTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['sometimes', 'date'],
            'description' => ['sometimes', 'string', 'max:500'],
            'type' => ['sometimes', 'in:manual,sale,purchase,payment,receipt,adjustment'],
            
            // Transaction details
            'details' => ['sometimes', 'array', 'min:2'],
            'details.*.account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'details.*.debit' => ['required_without:details.*.credit', 'numeric', 'min:0'],
            'details.*.credit' => ['required_without:details.*.debit', 'numeric', 'min:0'],
            'details.*.description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->details) {
                $totalDebits = 0;
                $totalCredits = 0;

                foreach ($this->details as $index => $detail) {
                    if (isset($detail['debit']) && isset($detail['credit']) && 
                        $detail['debit'] > 0 && $detail['credit'] > 0) {
                        $validator->errors()->add(
                            "details.{$index}", 
                            'A detail line cannot have both debit and credit amounts.'
                        );
                    }

                    if ((!isset($detail['debit']) || $detail['debit'] == 0) && 
                        (!isset($detail['credit']) || $detail['credit'] == 0)) {
                        $validator->errors()->add(
                            "details.{$index}", 
                            'A detail line must have either a debit or credit amount.'
                        );
                    }

                    $totalDebits += $detail['debit'] ?? 0;
                    $totalCredits += $detail['credit'] ?? 0;
                }

                if (abs($totalDebits - $totalCredits) > 0.01) {
                    $validator->errors()->add('details', 'Total debits must equal total credits.');
                }
            }
        });
    }
}