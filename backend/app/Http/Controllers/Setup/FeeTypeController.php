<?php

namespace App\Http\Controllers\Setup;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\StoreFeeTypeRequest;
use App\Http\Requests\Setup\UpdateFeeTypeRequest;
use App\Models\FeeType;
use App\Support\AuditLogger;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;

class FeeTypeController extends Controller
{
    public function index(): JsonResponse
    {
        $feeTypes = FeeType::query()
            ->orderBy('name')
            ->get()
            ->map(fn (FeeType $feeType) => $this->payload($feeType))
            ->values();

        return response()->json($feeTypes);
    }

    public function store(StoreFeeTypeRequest $request): JsonResponse
    {
        $data = $request->validated();

        $feeType = DB::transaction(function () use ($data) {
            $feeType = FeeType::query()->create([
                'name' => $data['name'],
                'code' => $data['code'],
                'is_active' => $data['is_active'] ?? true,
            ]);

            AuditLogger::record('fee_type.created', $feeType, [], $this->snapshot($feeType), 'Fee type created.');

            return $feeType;
        });

        return response()->json($this->payload($feeType), 201);
    }

    public function update(UpdateFeeTypeRequest $request, FeeType $feeType): JsonResponse
    {
        $data = $request->validated();
        $oldValues = $this->snapshot($feeType);

        $feeType = DB::transaction(function () use ($feeType, $data, $oldValues) {
            $feeType->name = $data['name'];
            $feeType->code = $data['code'];

            if (array_key_exists('is_active', $data)) {
                $feeType->is_active = $data['is_active'];
            }

            $feeType->save();

            AuditLogger::record('fee_type.updated', $feeType, $oldValues, $this->snapshot($feeType), 'Fee type updated.');

            return $feeType;
        });

        return response()->json($this->payload($feeType));
    }

    private function snapshot(FeeType $feeType): array
    {
        return [
            'name' => $feeType->name,
            'code' => $feeType->code,
            'is_active' => $feeType->is_active,
        ];
    }

    private function payload(FeeType $feeType): array
    {
        return [
            'id' => $feeType->id,
            'name' => $feeType->name,
            'code' => $feeType->code,
            'is_active' => $feeType->is_active,
            'created_at' => $feeType->created_at?->toIso8601String(),
        ];
    }
}
