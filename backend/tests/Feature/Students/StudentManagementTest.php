<?php

namespace Tests\Feature\Students;

use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_list_and_update_a_student(): void
    {
        $admin = User::factory()->admin()->create();
        $class = SchoolClass::factory()->create(['name' => 'Grade 12-A']);
        Sanctum::actingAs($admin);

        $response = $this->postJson('/api/students', [
            'full_name' => 'Sok Dara',
            'id_card_number' => 'ID-2026-0001',
            'class_id' => $class->id,
        ]);

        $response->assertCreated()
            ->assertJsonPath('full_name', 'Sok Dara')
            ->assertJsonPath('id_card_number', 'ID-2026-0001')
            ->assertJsonPath('class_name', 'Grade 12-A')
            ->assertJsonPath('has_account', false);

        $studentId = $response->json('id');

        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.id', $studentId);

        $this->patchJson("/api/students/{$studentId}", [
            'full_name' => 'Sok Dara Updated',
            'id_card_number' => 'ID-2026-0001',
            'class_id' => null,
        ])->assertOk()
            ->assertJsonPath('full_name', 'Sok Dara Updated')
            ->assertJsonPath('class_id', null)
            ->assertJsonPath('class_name', null);

        $this->assertDatabaseHas('students', [
            'id' => $studentId,
            'full_name' => 'Sok Dara Updated',
            'class_id' => null,
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.updated']);
    }

    public function test_duplicate_id_card_number_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create(['id_card_number' => 'ID-2026-0002']);
        Sanctum::actingAs($admin);

        $this->postJson('/api/students', [
            'full_name' => 'Another Student',
            'id_card_number' => 'ID-2026-0002',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('id_card_number');
    }

    public function test_unknown_class_is_rejected(): void
    {
        $admin = User::factory()->admin()->create();
        Sanctum::actingAs($admin);

        $this->postJson('/api/students', [
            'full_name' => 'No Class Student',
            'id_card_number' => 'ID-2026-0003',
            'class_id' => 999999,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('class_id');
    }

    public function test_students_can_be_searched_by_name_or_id_card(): void
    {
        $admin = User::factory()->admin()->create();
        Student::factory()->create([
            'full_name' => 'Chan Srey',
            'id_card_number' => 'ID-2026-0004',
        ]);
        Student::factory()->create([
            'full_name' => 'Lim Vibol',
            'id_card_number' => 'ID-2026-0005',
        ]);
        Sanctum::actingAs($admin);

        $this->getJson('/api/students?search=Srey')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.full_name', 'Chan Srey');

        $this->getJson('/api/students?search=ID-2026-0005')
            ->assertOk()
            ->assertJsonCount(1)
            ->assertJsonPath('0.full_name', 'Lim Vibol');
    }

    public function test_admin_can_soft_delete_a_student(): void
    {
        $admin = User::factory()->admin()->create();
        $student = Student::factory()->create();
        Sanctum::actingAs($admin);

        $this->deleteJson("/api/students/{$student->id}")->assertNoContent();

        $this->assertSoftDeleted('students', ['id' => $student->id]);
        $this->getJson('/api/students')
            ->assertOk()
            ->assertJsonCount(0);
        $this->assertDatabaseHas('audit_logs', ['action' => 'student.deleted']);
    }

    public function test_non_admin_cannot_manage_students(): void
    {
        $studentUser = User::factory()->create();
        Sanctum::actingAs($studentUser);

        $this->getJson('/api/students')->assertForbidden();
        $this->postJson('/api/students', [
            'full_name' => 'Blocked Student',
            'id_card_number' => 'ID-2026-0006',
        ])->assertForbidden();
        $this->assertDatabaseMissing('students', ['id_card_number' => 'ID-2026-0006']);
    }
}
