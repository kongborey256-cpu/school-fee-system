<?php

namespace App\Http\Controllers\Setup;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\StoreAcademicYearRequest;
use App\Http\Requests\Setup\UpdateAcademicYearRequest;
use App\Models\AcademicYear;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicYearController extends Controller
{
    public function index(): JsonResponse
    {
        $years = AcademicYear::query()
            ->orderByDesc('starts_on')
            ->get()
            ->map(fn (AcademicYear $year) => $this->payload($year))
            ->values();

        return response()->json($years);
    }

    public function store(StoreAcademicYearRequest $request): JsonResponse
    {
        $data = $request->validated();
        $setCurrent = (bool) ($data['is_current'] ?? false);

        $year = DB::transaction(function () use ($data, $setCurrent) {
            if ($setCurrent) {
                AcademicYear::query()->update(['is_current' => false]);
            }

            $year = AcademicYear::query()->create([
                'name' => $data['name'],
                'starts_on' => $data['starts_on'],
                'ends_on' => $data['ends_on'],
                'is_current' => $setCurrent,
            ]);

            AuditLogger::record('academic_year.created', $year, [], $this->snapshot($year), 'Academic year created.');

            return $year;
        });

        return response()->json($this->payload($year), 201);
    }

    public function update(UpdateAcademicYearRequest $request, AcademicYear $academicYear): JsonResponse
    {
        $data = $request->validated();
        $setCurrent = (bool) ($data['is_current'] ?? false);

        if (array_key_exists('is_current', $data) && ! $setCurrent && $academicYear->is_current) {
            throw ValidationException::withMessages([
                'is_current' => 'Set another academic year as current instead of unsetting the current year.',
            ]);
        }

        $oldValues = $this->snapshot($academicYear);

        $academicYear = DB::transaction(function () use ($academicYear, $data, $setCurrent, $oldValues) {
            if ($setCurrent) {
                AcademicYear::query()
                    ->whereKeyNot($academicYear->getKey())
                    ->update(['is_current' => false]);
            }

            $academicYear->name = $data['name'];
            $academicYear->starts_on = $data['starts_on'];
            $academicYear->ends_on = $data['ends_on'];

            if (array_key_exists('is_current', $data)) {
                $academicYear->is_current = $setCurrent;
            }

            $academicYear->save();

            AuditLogger::record('academic_year.updated', $academicYear, $oldValues, $this->snapshot($academicYear), 'Academic year updated.');

            return $academicYear;
        });

        return response()->json($this->payload($academicYear));
    }

    private function snapshot(AcademicYear $year): array
    {
        return [
            'name' => $year->name,
            'starts_on' => $year->starts_on->toDateString(),
            'ends_on' => $year->ends_on->toDateString(),
            'is_current' => $year->is_current,
        ];
    }

    private function payload(AcademicYear $year): array
    {
        return [
            'id' => $year->id,
            'name' => $year->name,
            'starts_on' => $year->starts_on->toDateString(),
            'ends_on' => $year->ends_on->toDateString(),
            'is_current' => $year->is_current,
            'created_at' => $year->created_at?->toIso8601String(),
        ];
    }
}
