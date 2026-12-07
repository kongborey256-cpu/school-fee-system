<?php

namespace Tests\Feature\Fees;

use App\Enums\StudentFeeStatus;
use App\Models\AcademicYear;
use App\Models\FeeStructure;
use App\Models\FeeType;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class StudentFeeAssignmentTest extends TestCase
{
    use RefreshDatabase;

    private function makeStructure(int $amountMinor = 12000): array
    {
        $year = AcademicYear::factory()->create();
        $class = SchoolClass::factory()->create();
        $feeType = FeeType::factory()->create(['name' => 'Tuition Fee']);

        $structure = FeeStructure::factory()->create([
            'academic_year_id' => $year->id,
            'class_id' => $class->id,
            'fee_type_id' => $feeType->id,
            'amount_minor' => $amountMinor,
            'currency' => 'USD',
        ]);

        return [$year, $class, $structure];
    }

    public function test_admin_assigns_a_fee_structure_to_students_with_snapshot_amounts(): void
    {
        [$year, $class, $structure] = $this->makeStructure(12550);

        $first = Student::factory()->create(['class_id' => $class->id]);
        $second = Student::factory()->create(['class_id' => $class->id]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/student-fees', [
            'fee_structure_id' => $structure->id,
            'student_ids' => [$first->id, $second->id],
            'due_date' => '2026-12-31',
        ])->assertCreated()
            ->assertJsonPath('created', 2)
            ->assertJsonPath('skipped', 0);

        $this->assertDatabaseCount('student_fees', 2);
        $this->assertDatabaseHas('student_fees', [
            'student_id' => $first->id,
            'fee_structure_id' => $structure->id,
            'amount_minor' => 12550,
            'currency' => 'USD',
            'status' => StudentFeeStatus::Unpaid->value,
            'due_date' => '2026-12-31 00:00:00',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'student_fees.assigned']);

        $this->getJson('/api/student-fees?academic_year_id='.$year->id)
            ->assertOk()
            ->assertJsonCount(2)
            ->assertJsonPath('0.amount', '125.50')
            ->assertJsonPath('0.status', 'unpaid')
            ->assertJsonPath('0.academic_year_name', $year->name)
            ->assertJsonPath('0.fee_type_name', 'Tuition Fee');

        $this->getJson('/api/student-fees?status=paid')->assertOk()->assertJsonCount(0);
    }

    public function test_reassigning_the_same_fee_does_not_create_duplicates(): void
    {
        [$year, $class, $structure] = $this->makeStructure();
        $student = Student::factory()->create(['class_id' => $class->id]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $payload = [
            'fee_structure_id' => $structure->id,
            'student_ids' => [$student->id],
        ];

        $this->postJson('/api/student-fees', $payload)->assertCreated();
        $this->postJson('/api/student-fees', $payload)
            ->assertCreated()
            ->assertJsonPath('created', 0)
            ->assertJsonPath('skipped', 1);

        $this->assertDatabaseCount('student_fees', 1);
    }

    public function test_students_must_belong_to_the_fee_structure_class(): void
    {
        [, , $structure] = $this->makeStructure();
        $otherClass = SchoolClass::factory()->create();
        $student = Student::factory()->create(['class_id' => $otherClass->id]);

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->postJson('/api/student-fees', [
            'fee_structure_id' => $structure->id,
            'student_ids' => [$student->id],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('student_ids');

        $this->assertDatabaseCount('student_fees', 0);
    }

    public function test_non_admin_cannot_manage_assignments(): void
    {
        [, , $structure] = $this->makeStructure();
        $student = Student::factory()->create();

        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/student-fees')->assertForbidden();
        $this->postJson('/api/student-fees', [
            'fee_structure_id' => $structure->id,
            'student_ids' => [$student->id],
        ])->assertForbidden();
    }

    public function test_student_sees_only_their_own_assigned_fees(): void
    {
        [, $class, $structure] = $this->makeStructure();

        $user = User::factory()->create();
        $own = Student::factory()->create(['class_id' => $class->id, 'user_id' => $user->id]);
        $other = Student::factory()->create(['class_id' => $class->id]);

        StudentFee::query()->create([
            'student_id' => $own->id,
            'fee_structure_id' => $structure->id,
            'amount_minor' => $structure->amount_minor,
            'currency' => $structure->currency,
            'status' => StudentFeeStatus::Unpaid,
        ]);
        StudentFee::query()->create([
            'student_id' => $other->id,
            'fee_structure_id' => $structure->id,
            'amount_minor' => $structure->amount_minor,
            'currency' => $structure->currency,
            'status' => StudentFeeStatus::Unpaid,
        ]);

        Sanctum::actingAs($user);

        $this->getJson('/api/student/fees')
            ->assertOk()
            ->assertJsonPath('student_id', $own->id)
            ->assertJsonCount(1, 'fees')
            ->assertJsonPath('fees.0.student_id', $own->id);
    }

    public function test_student_without_a_profile_sees_no_fees(): void
    {
        Sanctum::actingAs(User::factory()->create());

        $this->getJson('/api/student/fees')
            ->assertOk()
            ->assertJsonCount(0, 'fees');
    }

    public function test_admin_can_remove_an_unpaid_assignment_but_not_a_paid_one(): void
    {
        [, $class, $structure] = $this->makeStructure();
        $student = Student::factory()->create(['class_id' => $class->id]);

        $unpaid = StudentFee::query()->create([
            'student_id' => $student->id,
            'fee_structure_id' => $structure->id,
            'amount_minor' => $structure->amount_minor,
            'currency' => $structure->currency,
            'status' => StudentFeeStatus::Unpaid,
        ]);

        $paid = StudentFee::factory()->paid()->create();

        Sanctum::actingAs(User::factory()->admin()->create());

        $this->deleteJson("/api/student-fees/{$unpaid->id}")->assertNoContent();
        $this->assertDatabaseMissing('student_fees', ['id' => $unpaid->id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'student_fees.removed']);

        $this->deleteJson("/api/student-fees/{$paid->id}")
            ->assertUnprocessable()
            ->assertJsonValidationErrors('student_fee');
        $this->assertDatabaseHas('student_fees', ['id' => $paid->id]);
    }
}
