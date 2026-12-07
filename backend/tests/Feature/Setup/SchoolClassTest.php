<?php

namespace Tests\Feature\Setup;

use App\Models\SchoolClass;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class SchoolClassTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_a_class(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/setup/classes', [
            'name' => 'Grade 10-A',
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', 'Grade 10-A')
            ->assertJsonPath('is_active', true);

        $classId = $response->json('id');

        $this->patchJson("/api/setup/classes/{$classId}", [
            'name' => 'Grade 10-B',
            'is_active' => false,
        ])->assertOk()
            ->assertJsonPath('name', 'Grade 10-B')
            ->assertJsonPath('is_active', false);

        $this->assertDatabaseHas('classes', [
            'id' => $classId,
            'name' => 'Grade 10-B',
            'is_active' => false,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'school_class.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'school_class.updated']);
    }

    public function test_duplicate_class_name_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        SchoolClass::factory()->create(['name' => 'Grade 11-A']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/classes', [
            'name' => 'Grade 11-A',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_existing_classes_default_to_active(): void
    {
        $class = SchoolClass::factory()->create();

        $this->assertTrue($class->refresh()->is_active);
    }
}
