<?php

namespace App\Http\Requests\Setup;

use App\Support\Money;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateFeeStructureRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true && $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        $structure = $this->route('feeStructure');

        return [
            'academic_year_id' => [
                'required',
                'integer',
                Rule::exists('academic_years', 'id'),
                Rule::unique('fee_structures')
                    ->where(fn ($query) => $query
                        ->where('academic_year_id', $this->input('academic_year_id'))
                        ->where('class_id', $this->input('class_id'))
                        ->where('fee_type_id', $this->input('fee_type_id')))
                    ->ignore($structure),
            ],
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('is_active', true)],
            'fee_type_id' => ['required', 'integer', Rule::exists('fee_types', 'id')->where('is_active', true)],
            'amount' => ['required', 'string', 'regex:/^\d+(\.\d{1,2})?$/'],
            'currency' => ['sometimes', 'string', Rule::in([Money::currency()])],
            'is_active' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'academic_year_id.unique' => 'A fee structure already exists for this academic year, class, and fee type.',
            'class_id.exists' => 'The selected class must exist and be active.',
            'fee_type_id.exists' => 'The selected fee type must exist and be active.',
        ];
    }
}
