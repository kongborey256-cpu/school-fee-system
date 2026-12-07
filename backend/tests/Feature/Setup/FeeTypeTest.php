<?php

namespace Tests\Feature\Setup;

use App\Models\FeeType;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FeeTypeTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_a_fee_type(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/setup/fee-types', [
            'name' => 'Tuition Fee',
            'code' => 'tuition',
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'Tuition Fee')
            ->assertJsonPath('code', 'TUITION')
            ->assertJsonPath('is_active', true);

        $feeTypeId = $response->json('id');

        $this->patchJson("/api/setup/fee-types/{$feeTypeId}", [
            'name' => 'Tuition Fee Updated',
            'code' => 'tuition-updated',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('name', 'Tuition Fee Updated')
            ->assertJsonPath('code', 'TUITION-UPDATED')
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('audit_logs', ['action' => 'fee_type.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'fee_type.updated']);
    }

    public function test_duplicate_fee_type_name_and_code_are_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        FeeType::factory()->create(['name' => 'Library Fee', 'code' => 'LIBRARY']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/fee-types', [
            'name' => 'Library Fee',
            'code' => 'LIBRARY',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['name', 'code']);
    }
}
