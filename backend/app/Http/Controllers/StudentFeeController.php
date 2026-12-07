<?php

namespace App\Http\Controllers;

use App\Enums\StudentFeeStatus;
use App\Http\Requests\Fees\AssignStudentFeesRequest;
use App\Models\FeeStructure;
use App\Models\Student;
use App\Models\StudentFee;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StudentFeeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = StudentFee::query()
            ->with([
                'student.schoolClass',
                'feeStructure.academicYear',
                'feeStructure.feeType',
                'fee.term',
                'payment.receipt',
            ])
            ->orderBy('student_id')
            ->orderBy('id');

        $status = $request->query('status');

        if (in_array($status, [StudentFeeStatus::Unpaid->value, StudentFeeStatus::Paid->value], true)) {
            $query->where('status', $status);
        }

        $feeStructureId = $request->query('fee_structure_id');

        if ($feeStructureId !== null && $feeStructureId !== '') {
            $query->where('fee_structure_id', $feeStructureId);
        }

        $academicYearId = $request->query('academic_year_id');

        if ($academicYearId !== null && $academicYearId !== '') {
            $query->whereHas('feeStructure', fn ($query) => $query->where('academic_year_id', $academicYearId));
        }

        $classId = $request->query('class_id');

        if ($classId !== null && $classId !== '') {
            $query->whereHas('student', fn ($query) => $query->where('class_id', $classId));
        }

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->whereHas('student', function ($query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('id_card_number', 'like', "%{$search}%");
            });
        }

        return response()->json(
            $query->get()
                ->map(fn (StudentFee $studentFee) => $this->payload($studentFee))
                ->values(),
        );
    }

    public function store(AssignStudentFeesRequest $request): JsonResponse
    {
        $data = $request->validated();

        $structure = FeeStructure::query()->findOrFail($data['fee_structure_id']);

        $students = Student::query()
            ->whereIn('id', $data['student_ids'])
            ->get();

        $mismatched = $students
            ->filter(fn (Student $student) => $student->class_id !== $structure->class_id);

        if ($mismatched->isNotEmpty()) {
            throw ValidationException::withMessages([
                'student_ids' => 'All selected students must belong to the fee structure class.',
            ]);
        }

        $created = 0;
        $skipped = 0;

        DB::transaction(function () use ($students, $structure, $data, &$created, &$skipped) {
            foreach ($students as $student) {
                $assignment = StudentFee::query()->firstOrCreate(
                    [
                        'student_id' => $student->id,
                        'fee_structure_id' => $structure->id,
                    ],
                    [
                        'fee_id' => null,
                        'amount_minor' => $structure->amount_minor,
                        'currency' => $structure->currency,
                        'status' => StudentFeeStatus::Unpaid,
                        'due_date' => $data['due_date'] ?? null,
                    ],
                );

                $assignment->wasRecentlyCreated ? $created++ : $skipped++;
            }
        });

        AuditLogger::record(
            'student_fees.assigned',
            $structure,
            [],
            [
                'fee_structure_id' => $structure->id,
                'student_ids' => $students->pluck('id')->all(),
                'created' => $created,
                'skipped' => $skipped,
            ],
            'Fees assigned to students.',
        );

        return response()->json([
            'created' => $created,
            'skipped' => $skipped,
            'fee_structure_id' => $structure->id,
        ], 201);
    }

    public function destroy(StudentFee $studentFee): Response
    {
        if ($studentFee->isPaid() || $studentFee->payment()->exists()) {
            throw ValidationException::withMessages([
                'student_fee' => 'Paid fee assignments cannot be removed.',
            ]);
        }

        $oldValues = $this->payload($studentFee);

        DB::transaction(function () use ($studentFee, $oldValues) {
            $studentFee->delete();

            AuditLogger::record(
                'student_fees.removed',
                $studentFee,
                $oldValues,
                [],
                'Fee assignment removed.',
            );
        });

        return response()->noContent();
    }

    public function mine(Request $request): JsonResponse
    {
        $student = Student::query()
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $student) {
            return response()->json([
                'student_id' => null,
                'student_name' => null,
                'fees' => [],
            ]);
        }

        $fees = StudentFee::query()
            ->with([
                'student.schoolClass',
                'feeStructure.academicYear',
                'feeStructure.feeType',
                'fee.term',
                'payment.receipt',
            ])
            ->where('student_id', $student->id)
            ->orderByRaw("status = 'unpaid' desc")
            ->orderBy('id')
            ->get()
            ->map(fn (StudentFee $studentFee) => $this->payload($studentFee))
            ->values();

        return response()->json([
            'student_id' => $student->id,
            'student_name' => $student->full_name,
            'fees' => $fees,
        ]);
    }

    private function payload(StudentFee $studentFee): array
    {
        $structure = $studentFee->feeStructure;
        $student = $studentFee->student;
        $receipt = $studentFee->payment?->receipt;

        return [
            'id' => $studentFee->id,
            'student_id' => $studentFee->student_id,
            'student_name' => $student?->full_name,
            'id_card_number' => $student?->id_card_number,
            'class_name' => $student?->schoolClass?->name,
            'fee_structure_id' => $studentFee->fee_structure_id,
            'academic_year_name' => $structure?->academicYear?->name,
            'fee_type_name' => $structure?->feeType?->name,
            'fee_name' => $studentFee->feeName(),
            'amount' => $studentFee->amountDecimal(),
            'currency' => $studentFee->currencyCode(),
            'status' => $studentFee->status->value,
            'due_date' => $studentFee->due_date?->toDateString(),
            'paid_at' => $studentFee->paid_at?->toIso8601String(),
            'has_payment' => $studentFee->payment !== null,
            'receipt' => $receipt ? [
                'id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'issued_at' => $receipt->issued_at?->toIso8601String(),
            ] : null,
        ];
    }
}
