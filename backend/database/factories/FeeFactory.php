<?php

namespace Database\Factories;

use App\Models\Fee;
use App\Models\Term;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Fee>
 */
class FeeFactory extends Factory
{
    protected $model = Fee::class;

    public function definition(): array
    {
        return [
            'term_id' => Term::factory(),
            'name' => fake()->unique()->words(2, true),
            'amount' => fake()->randomFloat(2, 10, 500),
            'currency' => 'USD',
        ];
    }
}
