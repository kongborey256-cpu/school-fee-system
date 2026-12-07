<?php

namespace App\Http\Controllers;

use App\Http\Requests\Students\StoreStudentRequest;
use App\Http\Requests\Students\UpdateStudentRequest;
use App\Models\Student;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class StudentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = Student::query()
            ->with(['schoolClass', 'user'])
            ->orderBy('full_name');

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('full_name', 'like', "%{$search}%")
                    ->orWhere('id_card_number', 'like', "%{$search}%");
            });
        }

        $classId = $request->query('class_id');

        if ($classId !== null && $classId !== '') {
            $query->where('class_id', $classId);
        }

        return response()->json(
            $query->get()
                ->map(fn (Student $student) => $this->payload($student))
                ->values(),
        );
    }

    public function store(StoreStudentRequest $request): JsonResponse
    {
        $data = $request->validated();

        $student = DB::transaction(function () use ($data) {
            $student = Student::query()->create([
                'full_name' => $data['full_name'],
                'id_card_number' => $data['id_card_number'],
                'class_id' => $data['class_id'] ?? null,
            ]);

            AuditLogger::record('student.created', $student, [], $this->snapshot($student), 'Student created.');

            return $student;
        });

        $student->load(['schoolClass', 'user']);

        return response()->json($this->payload($student), 201);
    }

    public function update(UpdateStudentRequest $request, Student $student): JsonResponse
    {
        $data = $request->validated();
        $oldValues = $this->snapshot($student);

        $student = DB::transaction(function () use ($student, $data, $oldValues) {
            $student->full_name = $data['full_name'];
            $student->id_card_number = $data['id_card_number'];
            $student->class_id = $data['class_id'] ?? null;
            $student->save();

            AuditLogger::record('student.updated', $student, $oldValues, $this->snapshot($student), 'Student updated.');

            return $student;
        });

        $student->load(['schoolClass', 'user']);

        return response()->json($this->payload($student));
    }

    public function destroy(Student $student): Response
    {
        $oldValues = $this->snapshot($student);

        DB::transaction(function () use ($student, $oldValues) {
            $student->delete();

            AuditLogger::record('student.deleted', $student, $oldValues, [], 'Student removed.');
        });

        return response()->noContent();
    }

    private function snapshot(Student $student): array
    {
        return [
            'full_name' => $student->full_name,
            'id_card_number' => $student->id_card_number,
            'class_id' => $student->class_id,
        ];
    }

    private function payload(Student $student): array
    {
        return [
            'id' => $student->id,
            'full_name' => $student->full_name,
            'id_card_number' => $student->id_card_number,
            'class_id' => $student->class_id,
            'class_name' => $student->schoolClass?->name,
            'has_account' => $student->user_id !== null,
            'account_email' => $student->user?->email,
            'created_at' => $student->created_at?->toIso8601String(),
        ];
    }
}
