<?php

namespace App\Models;

use App\Enums\StudentFeeStatus;
use App\Support\Money;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'student_id',
    'fee_id',
    'fee_structure_id',
    'amount_minor',
    'currency',
    'status',
    'due_date',
    'paid_at',
])]
class StudentFee extends Model
{
    use HasFactory;

    protected function casts(): array
    {
        return [
            'status' => StudentFeeStatus::class,
            'due_date' => 'date',
            'paid_at' => 'datetime',
            'amount_minor' => 'integer',
        ];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function fee(): BelongsTo
    {
        return $this->belongsTo(Fee::class);
    }

    public function feeStructure(): BelongsTo
    {
        return $this->belongsTo(FeeStructure::class);
    }

    public function payment(): HasOne
    {
        return $this->hasOne(Payment::class);
    }

    public function isPaid(): bool
    {
        return $this->status === StudentFeeStatus::Paid;
    }

    public function feeName(): ?string
    {
        return $this->feeStructure?->feeType?->name ?? $this->fee?->name;
    }

    public function amountDecimal(): ?string
    {
        if ($this->amount_minor !== null) {
            return Money::toDecimal($this->amount_minor);
        }

        return $this->fee?->amount;
    }

    public function currencyCode(): ?string
    {
        return $this->currency ?? $this->fee?->currency;
    }
}
