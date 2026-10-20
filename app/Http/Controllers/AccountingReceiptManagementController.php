<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\StudentPayment;
use App\Models\User;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AccountingReceiptManagementController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $search = trim($request->string('search')->toString());
        $status = in_array($request->query('status'), ['issued', 'cancelled'], true) ? $request->query('status') : 'all';
        $cashierId = ctype_digit((string) $request->query('cashier')) ? (int) $request->query('cashier') : null;

        $payments = StudentPayment::query()
            ->with(['charge.student.user', 'recorder'])
            ->when($status !== 'all', fn ($query) => $query->where('status', $status))
            ->when($cashierId, fn ($query) => $query->where('recorded_by', $cashierId))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('official_receipt_no', 'like', "%{$search}%")
                        ->orWhereHas('charge', fn ($charge) => $charge->where('description', 'like', "%{$search}%"))
                        ->orWhereHas('charge.student', fn ($student) => $student->where('student_number', 'like', "%{$search}%"))
                        ->orWhereHas('charge.student.user', fn ($user) => $user->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('received_on')->latest('id')->paginate(25)->withQueryString()
            ->through(fn (StudentPayment $payment): array => [
                'id' => $payment->id,
                'student' => $payment->charge->student->user->name,
                'studentNumber' => $payment->charge->student->student_number,
                'description' => $payment->charge->description,
                'amount' => $payment->amount,
                'method' => $payment->method,
                'reference' => $payment->reference,
                'receiptNo' => $payment->official_receipt_no,
                'receivedOn' => $payment->received_on->toDateString(),
                'status' => $payment->status,
                'cashier' => $payment->recorder?->name ?? 'Unknown cashier',
                'cancellationReason' => $payment->cancellation_reason,
            ]);

        return Inertia::render('accounting/receipts', [
            'payments' => $payments,
            'cashiers' => User::role(Role::AccountingStaff->value)->orderBy('name')->get(['id', 'name'])->map(fn (User $user): array => ['id' => $user->id, 'name' => $user->name]),
            'filters' => ['search' => $search, 'status' => $status, 'cashier' => $cashierId ? (string) $cashierId : 'all'],
        ]);
    }
}
