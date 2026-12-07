<?php

namespace Database\Factories;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Payment>
 */
class PaymentFactory extends Factory
{
    protected $model = Payment::class;

    public function definition(): array
    {
        return [
            'student_fee_id' => StudentFee::factory(),
            'method' => PaymentMethod::OnlineSimulated,
            'amount' => 100.00,
            'currency' => 'USD',
            'status' => PaymentStatus::Success,
            'reference' => fake()->unique()->bothify('PAY-####-????'),
            'paid_at' => now(),
            'recorded_by' => null,
        ];
    }

    public function cash(): static
    {
        return $this->state(fn (array $attributes) => [
            'method' => PaymentMethod::Cash,
            'recorded_by' => User::factory()->admin(),
        ]);
    }
}
