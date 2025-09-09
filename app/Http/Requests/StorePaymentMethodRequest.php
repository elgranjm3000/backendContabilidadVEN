<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentMethodRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
                Rule::unique('payment_methods')->where('company_id', auth()->user()->company_id)
            ],
            'type' => ['required', 'in:cash,bank_transfer,check,credit_card,debit_card,digital_wallet,crypto'],
            'account_id' => [
                'required',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'requires_reference' => ['sometimes', 'boolean'],
            'is_active' => ['sometimes', 'boolean'],
            'configuration' => ['nullable', 'array'],
            
            // Configuration validations based on type
            'configuration.bank_account_id' => [
                'required_if:type,bank_transfer',
                'nullable',
                'integer',
                Rule::exists('bank_accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'configuration.processor' => ['required_if:type,credit_card,debit_card', 'nullable', 'string', 'max:100'],
            'configuration.merchant_id' => ['required_if:type,credit_card,debit_card', 'nullable', 'string', 'max:100'],
            'configuration.fee_percentage' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'configuration.provider' => ['required_if:type,digital_wallet', 'nullable', 'string', 'max:100'],
            'configuration.currency' => ['required_if:type,crypto', 'nullable', 'string', 'max:10'],
            'configuration.wallet_address' => ['required_if:type,crypto', 'nullable', 'string', 'max:200'],
            'configuration.network' => ['required_if:type,crypto', 'nullable', 'string', 'max:50'],
            'configuration.hold_days' => ['nullable', 'integer', 'min:0', 'max:30'],
            'configuration.confirmations_required' => ['nullable', 'integer', 'min:1', 'max:20'],
        ];
    }

    public function messages(): array
    {
        return [
            'name.unique' => 'A payment method with this name already exists.',
            'type.in' => 'Invalid payment method type.',
            'configuration.bank_account_id.required_if' => 'Bank account is required for bank transfer payment methods.',
            'configuration.processor.required_if' => 'Processor is required for card payment methods.',
            'configuration.merchant_id.required_if' => 'Merchant ID is required for card payment methods.',
            'configuration.provider.required_if' => 'Provider is required for digital wallet payment methods.',
            'configuration.currency.required_if' => 'Currency is required for crypto payment methods.',
            'configuration.wallet_address.required_if' => 'Wallet address is required for crypto payment methods.',
            'configuration.network.required_if' => 'Network is required for crypto payment methods.',
        ];
    }
}