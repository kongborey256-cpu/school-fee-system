<?php

namespace Tests\Feature\Setup;

use App\Models\AcademicYear;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AcademicYearTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_an_academic_year(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/setup/academic-years', [
            'name' => '2026-2027 Academic Year',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'is_current' => true,
        ]);

        $response->assertCreated()
            ->assertJsonPath('name', '2026-2027 Academic Year')
            ->assertJsonPath('is_current', true);

        $year = AcademicYear::query()->where('name', '2026-2027 Academic Year')->firstOrFail();

        $this->assertSame('2026-09-01', $year->starts_on->toDateString());
        $this->assertSame('2027-06-30', $year->ends_on->toDateString());
        $this->assertTrue($year->is_current);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_year.created',
        ]);
    }

    public function test_duplicate_academic_year_name_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        AcademicYear::factory()->create(['name' => '2026-2027 Academic Year']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/academic-years', [
            'name' => '2026-2027 Academic Year',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('name');
    }

    public function test_end_date_must_not_be_before_start_date(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/setup/academic-years', [
            'name' => 'Invalid Year',
            'starts_on' => '2027-06-30',
            'ends_on' => '2026-09-01',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('ends_on');
    }

    public function test_only_one_academic_year_can_be_current(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $first = AcademicYear::factory()->current()->create();

        $second = $this->postJson('/api/setup/academic-years', [
            'name' => '2027-2028 Academic Year',
            'starts_on' => '2027-09-01',
            'ends_on' => '2028-06-30',
            'is_current' => true,
        ])->assertCreated()->json();

        $this->assertFalse($first->refresh()->is_current);
        $this->assertTrue(AcademicYear::query()->findOrFail($second['id'])->is_current);
        $this->assertSame(1, AcademicYear::query()->where('is_current', true)->count());
    }

    public function test_admin_can_update_an_academic_year_and_set_it_current(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->create();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/setup/academic-years/{$year->id}", [
            'name' => 'Updated Year',
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'is_current' => true,
        ])->assertOk()
            ->assertJsonPath('name', 'Updated Year')
            ->assertJsonPath('is_current', true);

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'academic_year.updated',
            'auditable_id' => $year->id,
        ]);
    }

    public function test_current_academic_year_cannot_be_unset_without_another_current_year(): void
    {
        $admin = User::factory()->admin()->create();
        $year = AcademicYear::factory()->current()->create();
        Sanctum::actingAs($admin);

        $this->patchJson("/api/setup/academic-years/{$year->id}", [
            'name' => $year->name,
            'starts_on' => '2026-09-01',
            'ends_on' => '2027-06-30',
            'is_current' => false,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('is_current');
    }
}
