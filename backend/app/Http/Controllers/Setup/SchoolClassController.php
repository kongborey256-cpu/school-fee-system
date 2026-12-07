<?php

namespace App\Http\Controllers\Setup;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\StoreSchoolClassRequest;
use App\Http\Requests\Setup\UpdateSchoolClassRequest;
use App\Models\SchoolClass;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class SchoolClassController extends Controller
{
    public function index(): JsonResponse
    {
        $classes = SchoolClass::query()
            ->orderBy('name')
            ->get()
            ->map(fn (SchoolClass $class) => $this->payload($class))
            ->values();

        return response()->json($classes);
    }

    public function store(StoreSchoolClassRequest $request): JsonResponse
    {
        $data = $request->validated();

        $class = DB::transaction(function () use ($data) {
            $class = SchoolClass::query()->create([
                'name' => $data['name'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            AuditLogger::record('school_class.created', $class, [], $this->snapshot($class), 'Class created.');

            return $class;
        });

        return response()->json($this->payload($class), 201);
    }

    public function update(UpdateSchoolClassRequest $request, SchoolClass $schoolClass): JsonResponse
    {
        $data = $request->validated();
        $oldValues = $this->snapshot($schoolClass);

        $schoolClass = DB::transaction(function () use ($schoolClass, $data, $oldValues) {
            $schoolClass->name = $data['name'];

            if (array_key_exists('is_active', $data)) {
                $schoolClass->is_active = $data['is_active'];
            }

            $schoolClass->save();

            AuditLogger::record('school_class.updated', $schoolClass, $oldValues, $this->snapshot($schoolClass), 'Class updated.');

            return $schoolClass;
        });

        return response()->json($this->payload($schoolClass));
    }

    private function snapshot(SchoolClass $class): array
    {
        return [
            'name' => $class->name,
            'is_active' => $class->is_active,
        ];
    }

    private function payload(SchoolClass $class): array
    {
        return [
            'id' => $class->id,
            'name' => $class->name,
            'is_active' => $class->is_active,
            'created_at' => $class->created_at?->toIso8601String(),
        ];
    }
}
