<?php

namespace Database\Factories;

use App\Models\FeeType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeType>
 */
class FeeTypeFactory extends Factory
{
    protected $model = FeeType::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true).' Fee',
            'code' => strtoupper(fake()->unique()->bothify('FEE-####')),
            'is_active' => true,
        ];
    }
}
