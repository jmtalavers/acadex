<?php

namespace App\Http\Controllers;

use App\Models\StudentCharge;
use App\Models\StudentPayment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class StudentFinanceController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $studentId = $request->user()->student?->id;
        $charges = $studentId === null ? collect() : StudentCharge::query()->where('student_id', $studentId)
            ->with('term')->withSum(['payments as payments_sum_amount' => fn ($query) => $query->where('status', 'issued')], 'amount')->orderByRaw('due_on IS NULL')->orderBy('due_on')->get();
        $payments = $studentId === null ? collect() : StudentPayment::query()->whereHas('charge', fn ($query) => $query->where('student_id', $studentId))
            ->with('charge')->latest('received_on')->latest('id')->get();

        return Inertia::render('student/finance', [
            'charges' => $charges->map(fn (StudentCharge $charge): array => ['id' => $charge->id, 'description' => $charge->description, 'term' => $charge->term?->name, 'amount' => $charge->amount, 'paid' => number_format((float) ($charge->payments_sum_amount ?? 0), 2, '.', ''), 'dueOn' => $charge->due_on?->toDateString()]),
            'payments' => $payments->map(fn (StudentPayment $payment): array => ['id' => $payment->id, 'description' => $payment->charge->description, 'amount' => $payment->amount, 'method' => $payment->method, 'reference' => $payment->reference, 'receiptNo' => $payment->official_receipt_no, 'receivedOn' => $payment->received_on->toDateString(), 'status' => $payment->status, 'cancellationReason' => $payment->cancellation_reason]),
        ]);
    }
}
