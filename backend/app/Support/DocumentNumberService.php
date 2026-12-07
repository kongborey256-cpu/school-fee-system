<?php

namespace App\Support;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;

class DocumentNumberService
{
    public function next(string $documentType, string $period, string $prefix): string
    {
        return DB::transaction(function () use ($documentType, $period, $prefix) {
            DocumentSequence::query()->firstOrCreate(
                ['document_type' => $documentType, 'period' => $period],
                ['next_number' => 1],
            );

            $sequence = DocumentSequence::query()
                ->where('document_type', $documentType)
                ->where('period', $period)
                ->lockForUpdate()
                ->firstOrFail();

            $number = $sequence->next_number;

            $sequence->increment('next_number');

            return sprintf('%s-%s-%06d', $prefix, $period, $number);
        });
    }
}
