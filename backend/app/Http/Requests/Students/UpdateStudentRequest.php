<?php

namespace App\Http\Requests\Students;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true && $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'id_card_number' => [
                'required',
                'string',
                'max:100',
                Rule::unique('students', 'id_card_number')->ignore($this->route('student')),
            ],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ];
    }
}
