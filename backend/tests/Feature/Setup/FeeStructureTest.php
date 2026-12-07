<?php

namespace Tests\Feature\Setup;

use App\Models\AcademicYear;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeeStructureTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_fee_structure_in_minor_units(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create();
        $class = SchoolClass::factory()->create();
        $feeType = FeeType::factory()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/setup/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount' => '1200.00',
        ]);

        $response->assertCreated()
            ->assertJsonPath('amount_minor', 120000)
            ->assertJsonPath('amount', '1200.00')
            ->assertJsonPath('currency', 'USD')
            ->assertJsonPath('is_active', true);

        $this->assertDatabaseHas('fee_structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount_minor' => 120000,
            'currency' => 'USD',
        ]);

        $this->assertDatabaseHas('audit_logs', ['action' => 'fee_structure.created']);
    }

    public function test_duplicate_fee_structure_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create();
        $class = SchoolClass::factory()->create();
        $feeType = FeeType::factory()->create();
        FeeStructure::factory()->create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
        ]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount' => '500.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('academic_year_id');
    }

    public function test_amount_must_be_greater_than_zero_and_use_at_most_two_decimals(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create();
        $class = SchoolClass::factory()->create();
        $feeType = FeeType::factory()->create();
        Sanctum::actingAs($admin);

        foreach (['0', '0.00', '10.001', '-10.00'] as $amount) {
            $this->postJson('/api/setup/fee-structures', [
                'academic_year_id' => $year->id,
                'class_id' => $class->id,
                'fee_type_id' => $feeType->id,
                'amount' => $amount,
            ])->assertUnprocessable()
                ->assertJsonValidationErrors('amount');
        }

        $this->assertDatabaseCount('fee_structures', 0);
    }

    public function test_non_usd_currency_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create();
        $class = SchoolClass::factory()->create();
        $feeType = FeeType::factory()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount' => '100.00',
            'currency' => 'KHR',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('currency');
    }

    public function test_inactive_class_or_fee_type_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create();
        $class = SchoolClass::factory()->create(['is_active' => false]);
        $feeType = FeeType::factory()->create(['is_active' => false]);
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/fee-structures', [
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount' => '100.00',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['class_id', 'fee_type_id']);
    }

    public function test_admin_can_update_a_fee_structure(): void
    {
        $admin = User::factory()->admin()->create();
        $structure = FeeStructure::factory()->create();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/setup/fee-structures/{$structure->id}", [
            'academic_year_id' => $structure->academic_year_id,
            'class_id' => $structure->class_id,
            'fee_type_id' => $structure->fee_type_id,
            'amount' => '1350.50',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('amount_minor', 135050)
            ->assertJsonPath('amount', '1350.50')
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('fee_structures', [
            'id' => $structure->id,
            'amount_minor' => 135050,
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'fee_structure.updated']);
    }
}
