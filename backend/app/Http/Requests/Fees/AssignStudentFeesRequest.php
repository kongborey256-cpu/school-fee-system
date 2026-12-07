<?php

namespace App\Http\Requests\Fees;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class AssignStudentFeesRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true && $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'fee_structure_id' => [
                'required',
                'integer',
                Rule::exists('fee_structures', 'id')->where('is_active', true),
            ],
            'student_ids' => ['required', 'array', 'min:1'],
            'student_ids.*' => [
                'integer',
                'distinct',
                Rule::exists('students', 'id')->whereNull('deleted_at'),
            ],
            'due_date' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'fee_structure_id.exists' => 'The selected fee structure must exist and be active.',
            'student_ids.required' => 'Select at least one student.',
        ];
    }
}
