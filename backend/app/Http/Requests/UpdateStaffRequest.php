<?php

namespace App\Http\Requests;

use App\Enums\Role;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class UpdateStaffRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() === true && $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            'role' => ['sometimes', 'required', 'string', Rule::in(Role::staffValues())],
            'is_active' => ['sometimes', 'required', 'boolean'],
            'password' => ['sometimes', 'nullable', 'confirmed', Password::defaults()],
            'reason' => ['sometimes', 'nullable', 'string', 'max:500'],
        ];
    }
}
