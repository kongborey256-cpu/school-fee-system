<?php

namespace Database\Factories;

use App\Models\Payment;
use App\Models\Receipt;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Receipt>
 */
class ReceiptFactory extends Factory
{
    protected $model = Receipt::class;

    public function definition(): array
    {
        return [
            'payment_id' => Payment::factory(),
            'receipt_number' => fake()->unique()->bothify('RCPT-####-????'),
            'issued_at' => now(),
        ];
    }
}
