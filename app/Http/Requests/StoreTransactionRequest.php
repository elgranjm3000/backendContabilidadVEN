<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTransactionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'transaction_date' => ['required', 'date'],
            'description' => ['required', 'string', 'max:500'],
            'type' => ['required', 'in:manual,sale,purchase,payment,receipt,adjustment'],
            
            // Transaction details
            'details' => ['required', 'array', 'min:2'],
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
                    // Ensure either debit or credit is provided, but not both
                    if (isset($detail['debit']) && isset($detail['credit']) && 
                        $detail['debit'] > 0 && $detail['credit'] > 0) {
                        $validator->errors()->add(
                            "details.{$index}", 
                            'A detail line cannot have both debit and credit amounts.'
                        );
                    }

                    // Ensure at least one amount is provided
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

                // Validate that debits equal credits
                if (abs($totalDebits - $totalCredits) > 0.01) {
                    $validator->errors()->add('details', 'Total debits must equal total credits.');
                }
            }
        });
    }

    public function messages(): array
    {
        return [
            'details.min' => 'A transaction must have at least 2 detail lines.',
            'details.*.account_id.required' => 'Each detail line must have an account.',
            'details.*.account_id.exists' => 'The selected account does not exist.',
        ];
    }
}