<?php

namespace Database\Factories;

use App\Enums\StudentFeeStatus;
use App\Models\Fee;
use App\Models\Student;
use App\Models\StudentFee;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<StudentFee>
 */
class StudentFeeFactory extends Factory
{
    protected $model = StudentFee::class;

    public function definition(): array
    {
        return [
            'student_id' => Student::factory(),
            'fee_id' => Fee::factory(),
            'status' => StudentFeeStatus::Unpaid,
            'due_date' => null,
            'paid_at' => null,
        ];
    }

    public function paid(): static
    {
        return $this->state(fn (array $attributes) => [
            'status' => StudentFeeStatus::Paid,
            'paid_at' => now(),
        ]);
    }
}
