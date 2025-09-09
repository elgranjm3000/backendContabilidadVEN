<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAccountRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('accounts')->where('company_id', auth()->user()->company_id)
            ],
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', 'in:asset,liability,equity,income,expense'],
            'parent_id' => [
                'nullable',
                'integer',
                Rule::exists('accounts', 'id')->where('company_id', auth()->user()->company_id)
            ],
            'is_active' => ['sometimes', 'boolean'],
            'description' => ['nullable', 'string'],
        ];
    }

    public function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            if ($this->parent_id) {
                $parent = \App\Models\Account::find($this->parent_id);
                if ($parent && $parent->type !== $this->type) {
                    $validator->errors()->add('type', 'Account type must match parent account type.');
                }
            }
        });
    }
}