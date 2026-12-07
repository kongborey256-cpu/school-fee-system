<?php

namespace Database\Seeders;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StudentFeeStatus;
use App\Models\Fee;
use App\Models\Payment;
use App\Models\Receipt;
use App\Models\SchoolClass;
use App\Models\Student;
use App\Models\StudentFee;
use App\Models\Term;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $grade10 = SchoolClass::query()->firstOrCreate(['name' => 'Grade 10 - A']);
        $grade11 = SchoolClass::query()->firstOrCreate(['name' => 'Grade 11 - B']);

        $term = Term::query()->firstOrCreate(
            ['name' => 'Term 1 2026'],
            ['start_date' => '2026-01-01', 'end_date' => '2026-03-31', 'is_active' => true],
        );

        $tuition = Fee::query()->firstOrCreate(
            ['term_id' => $term->id, 'name' => 'Tuition Fee'],
            ['amount' => 120.00, 'currency' => 'USD'],
        );

        $library = Fee::query()->firstOrCreate(
            ['term_id' => $term->id, 'name' => 'Library Fee'],
            ['amount' => 20.00, 'currency' => 'USD'],
        );

        $studentUser = User::query()->firstOrCreate(
            ['email' => 'student.demo@example.com'],
            ['name' => 'Demo Student', 'password' => Str::password(32)],
        );

        $withAccount = Student::query()->firstOrCreate(
            ['id_card_number' => 'ID-1001'],
            [
                'user_id' => $studentUser->id,
                'full_name' => 'Demo Student With Account',
                'class_id' => $grade10->id,
            ],
        );

        $withoutAccount = Student::query()->firstOrCreate(
            ['id_card_number' => 'ID-1002'],
            [
                'user_id' => null,
                'full_name' => 'Demo Student Cash Only',
                'class_id' => $grade11->id,
            ],
        );

        StudentFee::query()->firstOrCreate(
            ['student_id' => $withAccount->id, 'fee_id' => $tuition->id],
            ['status' => StudentFeeStatus::Unpaid],
        );

        StudentFee::query()->firstOrCreate(
            ['student_id' => $withoutAccount->id, 'fee_id' => $library->id],
            ['status' => StudentFeeStatus::Unpaid],
        );

        $paidAssignment = StudentFee::query()->firstOrCreate(
            ['student_id' => $withAccount->id, 'fee_id' => $library->id],
            ['status' => StudentFeeStatus::Paid, 'paid_at' => now()],
        );

        if (! $paidAssignment->isPaid()) {
            $paidAssignment->status = StudentFeeStatus::Paid;
            $paidAssignment->paid_at = $paidAssignment->paid_at ?? now();
            $paidAssignment->save();
        }

        $payment = Payment::query()->firstOrCreate(
            ['student_fee_id' => $paidAssignment->id],
            [
                'method' => PaymentMethod::OnlineSimulated,
                'amount' => $library->amount,
                'currency' => $library->currency,
                'status' => PaymentStatus::Success,
                'reference' => 'PAY-DEMO-0001',
                'paid_at' => now(),
                'recorded_by' => null,
            ],
        );

        Receipt::query()->firstOrCreate(
            ['payment_id' => $payment->id],
            ['receipt_number' => 'RCPT-DEMO-0001', 'issued_at' => now()],
        );
    }
}
