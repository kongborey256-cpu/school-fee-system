<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RecordCashPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isStaff() === true && $this->user()?->isActive() === true;
    }

    public function rules(): array
    {
        return [
            'student_fee_id' => [
                'required',
                'integer',
                Rule::exists('student_fees', 'id'),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'student_fee_id.exists' => 'The selected fee assignment does not exist.',
        ];
    }
}
