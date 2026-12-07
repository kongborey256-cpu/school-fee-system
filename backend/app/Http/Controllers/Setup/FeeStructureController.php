<?php

namespace App\Http\Controllers\Setup;

use App\Http\Controllers\Controller;
use App\Http\Requests\Setup\StoreFeeStructureRequest;
use App\Http\Requests\Setup\UpdateFeeStructureRequest;
use App\Models\FeeStructure;
use App\Support\AuditLogger;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FeeStructureController extends Controller
{
    public function index(): JsonResponse
    {
        $structures = FeeStructure::query()
            ->with(['academicYear', 'schoolClass', 'feeType'])
            ->orderByDesc('academic_year_id')
            ->orderBy('class_id')
            ->orderBy('fee_type_id')
            ->get()
            ->map(fn (FeeStructure $structure) => $this->payload($structure))
            ->values();

        return response()->json($structures);
    }

    public function store(StoreFeeStructureRequest $request): JsonResponse
    {
        $data = $request->validated();
        $amountMinor = $this->amountMinor($data['amount']);
        $currency = $this->currency($data);

        $structure = DB::transaction(function () use ($data, $amountMinor, $currency) {
            $structure = FeeStructure::query()->create([
                'academic_year_id' => $data['academic_year_id'],
                'class_id' => $data['class_id'],
                'fee_type_id' => $data['fee_type_id'],
                'amount_minor' => $amountMinor,
                'currency' => $currency,
                'is_active' => $data['is_active'] ?? true,
            ]);

            $structure->load(['academicYear', 'schoolClass', 'feeType']);

            AuditLogger::record('fee_structure.created', $structure, [], $this->snapshot($structure), 'Fee structure created.');

            return $structure;
        });

        return response()->json($this->payload($structure), 201);
    }

    public function update(UpdateFeeStructureRequest $request, FeeStructure $feeStructure): JsonResponse
    {
        $data = $request->validated();
        $amountMinor = $this->amountMinor($data['amount']);
        $currency = $this->currency($data);
        $oldValues = $this->snapshot($feeStructure);

        $feeStructure = DB::transaction(function () use ($feeStructure, $data, $amountMinor, $currency, $oldValues) {
            $feeStructure->academic_year_id = $data['academic_year_id'];
            $feeStructure->class_id = $data['class_id'];
            $feeStructure->fee_type_id = $data['fee_type_id'];
            $feeStructure->amount_minor = $amountMinor;
            $feeStructure->currency = $currency;

            if (array_key_exists('is_active', $data)) {
                $feeStructure->is_active = $data['is_active'];
            }

            $feeStructure->save();
            $feeStructure->load(['academicYear', 'schoolClass', 'feeType']);

            AuditLogger::record('fee_structure.updated', $feeStructure, $oldValues, $this->snapshot($feeStructure), 'Fee structure updated.');

            return $feeStructure;
        });

        return response()->json($this->payload($feeStructure));
    }

    private function amountMinor(string $amount): int
    {
        $amountMinor = Money::toMinor($amount);

        if ($amountMinor <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'The amount must be greater than zero.',
            ]);
        }

        return $amountMinor;
    }

    private function currency(array $data): string
    {
        return Money::assertSupportedCurrency($data['currency'] ?? Money::currency());
    }

    private function snapshot(FeeStructure $structure): array
    {
        return [
            'academic_year_id' => $structure->academic_year_id,
            'class_id' => $structure->class_id,
            'fee_type_id' => $structure->fee_type_id,
            'amount_minor' => $structure->amount_minor,
            'currency' => $structure->currency,
            'is_active' => $structure->is_active,
        ];
    }

    private function payload(FeeStructure $structure): array
    {
        return [
            'id' => $structure->id,
            'academic_year_id' => $structure->academic_year_id,
            'academic_year_name' => $structure->academicYear?->name,
            'class_id' => $structure->class_id,
            'class_name' => $structure->schoolClass?->name,
            'fee_type_id' => $structure->fee_type_id,
            'fee_type_name' => $structure->feeType?->name,
            'amount_minor' => $structure->amount_minor,
            'amount' => Money::toDecimal($structure->amount_minor),
            'currency' => $structure->currency,
            'is_active' => $structure->is_active,
            'created_at' => $structure->created_at?->toIso8601String(),
        ];
    }
}
