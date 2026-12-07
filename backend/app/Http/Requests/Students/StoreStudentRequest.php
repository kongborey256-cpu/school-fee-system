<?php

namespace App\Http\Requests\Students;

use Illuminate\Foundation\Http\FormRequest;

class StoreStudentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true && $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'full_name' => ['required', 'string', 'max:255'],
            'id_card_number' => ['required', 'string', 'max:100', 'unique:students,id_card_number'],
            'class_id' => ['nullable', 'integer', 'exists:classes,id'],
        ];
    }
}
