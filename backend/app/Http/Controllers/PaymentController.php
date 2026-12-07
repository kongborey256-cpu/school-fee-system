<?php

namespace App\Http\Controllers;

use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\StudentFeeStatus;
use App\Http\Requests\RecordCashPaymentRequest;
use App\Models\Payment;
use App\Models\StudentFee;
use App\Support\AuditLogger;
use App\Support\DocumentNumberService;
use App\Support\Money;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class PaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Payment::class);

        $query = Payment::query()
            ->with([
                'studentFee.student.schoolClass',
                'studentFee.fee.term',
                'receipt',
                'recordedBy',
            ])
            ->orderByDesc('paid_at')
            ->orderByDesc('id');

        $search = trim((string) $request->query('search', ''));

        if ($search !== '') {
            $query->where(function ($query) use ($search) {
                $query->where('reference', 'like', "%{$search}%")
                    ->orWhereHas('receipt', fn ($query) => $query->where('receipt_number', 'like', "%{$search}%"))
                    ->orWhereHas('studentFee.student', function ($query) use ($search) {
                        $query->where('full_name', 'like', "%{$search}%")
                            ->orWhere('id_card_number', 'like', "%{$search}%");
                    });
            });
        }

        $method = $request->query('method');

        if (in_array($method, [PaymentMethod::Cash->value, PaymentMethod::OnlineSimulated->value], true)) {
            $query->where('method', $method);
        }

        return response()->json(
            $query->get()
                ->map(fn (Payment $payment) => $this->payload($payment))
                ->values(),
        );
    }

    public function payable(): JsonResponse
    {
        Gate::authorize('create', Payment::class);

        $fees = StudentFee::query()
            ->with(['student.schoolClass', 'fee.term'])
            ->where('status', StudentFeeStatus::Unpaid->value)
            ->whereDoesntHave('payment')
            ->orderBy('id')
            ->get()
            ->map(fn (StudentFee $studentFee) => $this->payablePayload($studentFee))
            ->values();

        return response()->json($fees);
    }

    public function storeCash(RecordCashPaymentRequest $request): JsonResponse
    {
        Gate::authorize('create', Payment::class);

        $data = $request->validated();
        $recordedAt = now();
        $period = $recordedAt->format('Y');

        $payment = DB::transaction(function () use ($data, $recordedAt, $period, $request) {
            $studentFee = StudentFee::query()
                ->with('fee')
                ->lockForUpdate()
                ->findOrFail($data['student_fee_id']);

            if ($studentFee->isPaid() || $studentFee->payment()->exists()) {
                abort(409, 'This fee has already been paid.');
            }

            $fee = $studentFee->fee;
            $currency = Money::assertSupportedCurrency($fee->currency);
            $reference = app(DocumentNumberService::class)->next('payment', $period, 'PAY');

            $payment = Payment::query()->create([
                'student_fee_id' => $studentFee->id,
                'method' => PaymentMethod::Cash,
                'amount' => $fee->amount,
                'currency' => $currency,
                'status' => PaymentStatus::Success,
                'reference' => $reference,
                'paid_at' => $recordedAt,
                'recorded_by' => $request->user()->id,
            ]);

            $studentFee->status = StudentFeeStatus::Paid;
            $studentFee->paid_at = $recordedAt;
            $studentFee->save();

            $receipt = $payment->receipt()->create([
                'receipt_number' => app(DocumentNumberService::class)->next('receipt', $period, 'RCPT'),
                'issued_at' => $recordedAt,
            ]);

            AuditLogger::record(
                'payment.cash_recorded',
                $payment,
                [],
                [
                    'student_fee_id' => $studentFee->id,
                    'amount' => $fee->amount,
                    'currency' => $currency,
                    'reference' => $reference,
                    'receipt_number' => $receipt->receipt_number,
                ],
                'Cash payment recorded.',
            );

            return $payment;
        });

        $payment->load([
            'studentFee.student.schoolClass',
            'studentFee.fee.term',
            'receipt',
            'recordedBy',
        ]);

        return response()->json($this->payload($payment), 201);
    }

    public function show(Payment $payment): JsonResponse
    {
        Gate::authorize('view', $payment);

        $payment->load([
            'studentFee.student.schoolClass',
            'studentFee.fee.term',
            'receipt',
            'recordedBy',
        ]);

        return response()->json($this->payload($payment));
    }

    private function payablePayload(StudentFee $studentFee): array
    {
        return [
            'id' => $studentFee->id,
            'student_id' => $studentFee->student_id,
            'student_name' => $studentFee->student?->full_name,
            'id_card_number' => $studentFee->student?->id_card_number,
            'class_name' => $studentFee->student?->schoolClass?->name,
            'fee_id' => $studentFee->fee_id,
            'fee_name' => $studentFee->fee?->name,
            'term_name' => $studentFee->fee?->term?->name,
            'amount' => $studentFee->fee?->amount,
            'currency' => $studentFee->fee?->currency,
            'due_date' => $studentFee->due_date?->toDateString(),
        ];
    }

    private function payload(Payment $payment): array
    {
        $studentFee = $payment->studentFee;
        $fee = $studentFee?->fee;
        $student = $studentFee?->student;
        $receipt = $payment->receipt;

        return [
            'id' => $payment->id,
            'student_fee_id' => $payment->student_fee_id,
            'student_name' => $student?->full_name,
            'id_card_number' => $student?->id_card_number,
            'class_name' => $student?->schoolClass?->name,
            'fee_name' => $fee?->name,
            'term_name' => $fee?->term?->name,
            'method' => $payment->method->value,
            'method_label' => $payment->method === PaymentMethod::Cash ? 'Cash' : 'Online (simulated)',
            'amount' => $payment->amount,
            'currency' => $payment->currency,
            'status' => $payment->status->value,
            'reference' => $payment->reference,
            'paid_at' => $payment->paid_at?->toIso8601String(),
            'recorded_by' => $payment->recordedBy?->name,
            'receipt' => $receipt ? [
                'id' => $receipt->id,
                'receipt_number' => $receipt->receipt_number,
                'issued_at' => $receipt->issued_at?->toIso8601String(),
            ] : null,
        ];
    }
}
