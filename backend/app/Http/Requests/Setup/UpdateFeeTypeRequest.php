<?php

namespace App\Http\Requests\Setup;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeeTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true && $this->user()?->isActive() === true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('code')) {
            $this->merge(['code' => strtoupper(trim((string) $this->input('code')))]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:100',
                Rule::unique('fee_types', 'name')->ignore($this->route('feeType')),
            ],
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('fee_types', 'code')->ignore($this->route('feeType')),
            ],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }
}
