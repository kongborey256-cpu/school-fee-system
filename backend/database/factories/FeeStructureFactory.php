<?php

namespace Database\Factories;

use App\Models\AcademicYear;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\SchoolClass;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<FeeStructure>
 */
class FeeStructureFactory extends Factory
{
    protected $model = FeeStructure::class;

    public function definition(): array
    {
        return [
            'academic_year_id' => AcademicYear::factory(),
            'class_id' => SchoolClass::factory(),
            'fee_type_id' => FeeType::factory(),
            'amount_minor' => fake()->numberBetween(1000, 1000000),
            'currency' => 'USD',
            'is_active' => true,
        ];
    }
}
