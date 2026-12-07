<?php

namespace Tests\Feature\Domain;

use App\Models\Fee;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\Term;
use App\Models\User;
use Database\Seeders\DemoDataSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DomainSchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_student_can_exist_without_a_user_account(): void
    {
        $student = Student::factory()->create(['user_id' => null]);

        $this->assertNull($student->user_id);
        $this->assertDatabaseHas('students', [
            'id' => $student->id,
            'user_id' => null,
        ]);
    }

    public function test_student_relationships_to_user_and_class(): void
    {
        $user = User::factory()->create();
        $class = SchoolClass::factory()->create();
        $student = Student::factory()->create([
            'user_id' => $user->id,
            'class_id' => $class->id,
        ]);

        $this->assertTrue($student->user->is($user));
        $this->assertTrue($student->schoolClass->is($class));
        $this->assertTrue($class->students->contains($student));
    }

    public function test_id_card_number_must_be_unique(): void
    {
        Student::factory()->create(['id_card_number' => 'ID-UNIQUE-1']);

        $this->expectException(QueryException::class);

        Student::factory()->create(['id_card_number' => 'ID-UNIQUE-1']);
    }

    public function test_fee_currency_defaults_to_usd(): void
    {
        $term = Term::factory()->create();

        $fee = Fee::query()->create([
            'term_id' => $term->id,
            'name' => 'Default Currency Fee',
            'amount' => 10.00,
        ]);

        $this->assertSame('USD', $fee->refresh()->currency);
    }

    public function test_fee_assignment_is_unique_per_student_and_fee(): void
    {
        $student = Student::factory()->create();
        $fee = Fee::factory()->create();

        StudentFee::factory()->create([
            'student_id' => $student->id,
            'fee_id' => $fee->id,
        ]);

        $this->expectException(QueryException::class);

        StudentFee::factory()->create([
            'student_id' => $student->id,
            'fee_id' => $fee->id,
        ]);
    }

    public function test_a_student_fee_can_have_only_one_payment(): void
    {
        $studentFee = StudentFee::factory()->create();

        Payment::factory()->create(['student_fee_id' => $studentFee->id]);

        $this->expectException(QueryException::class);

        Payment::factory()->create(['student_fee_id' => $studentFee->id]);
    }

    public function test_payment_and_receipt_relationships(): void
    {
        $studentFee = StudentFee::factory()->paid()->create();
        $payment = Payment::factory()->create(['student_fee_id' => $studentFee->id]);
        $receipt = Receipt::factory()->create(['payment_id' => $payment->id]);

        $this->assertTrue($payment->studentFee->is($studentFee));
        $this->assertTrue($payment->receipt->is($receipt));
        $this->assertTrue($receipt->payment->is($payment));
        $this->assertTrue($studentFee->payment->is($payment));
    }

    public function test_term_fee_relationship(): void
    {
        $term = Term::factory()->create();
        $fee = Fee::factory()->create(['term_id' => $term->id]);

        $this->assertTrue($term->fees->contains($fee));
        $this->assertTrue($fee->term->is($term));
    }

    public function test_demo_data_seeder_creates_expected_dummy_records(): void
    {
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('classes', 2);
        $this->assertDatabaseCount('terms', 1);
        $this->assertDatabaseCount('fees', 2);
        $this->assertDatabaseCount('students', 2);
        $this->assertDatabaseCount('student_fees', 3);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('receipts', 1);

        $this->assertDatabaseHas('students', [
            'id_card_number' => 'ID-1002',
            'user_id' => null,
        ]);

        $paid = StudentFee::query()
            ->whereHas('student', fn ($query) => $query->where('id_card_number', 'ID-1001'))
            ->whereHas('fee', fn ($query) => $query->where('name', 'Library Fee'))
            ->firstOrFail();

        $this->assertTrue($paid->isPaid());
        $this->assertNotNull($paid->payment);
        $this->assertNotNull($paid->payment->receipt);
        $this->assertSame('20.00', $paid->payment->amount);
        $this->assertSame('USD', $paid->payment->currency);
    }

    public function test_demo_data_seeder_is_idempotent(): void
    {
        $this->seed(DemoDataSeeder::class);
        $this->seed(DemoDataSeeder::class);

        $this->assertDatabaseCount('classes', 2);
        $this->assertDatabaseCount('students', 2);
        $this->assertDatabaseCount('student_fees', 3);
        $this->assertDatabaseCount('payments', 1);
        $this->assertDatabaseCount('receipts', 1);
    }
}
