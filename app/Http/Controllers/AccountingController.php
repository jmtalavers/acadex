<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Models\AcademicTerm;
use App\Models\AuditLog;
use App\Models\FeeItem;
use App\Models\Program;
use App\Models\ReceiptBooklet;
use App\Models\Student;
use App\Models\StudentCharge;
use App\Models\StudentPayment;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class AccountingController extends Controller
{
    public function index(Request $request): Response
    {
        $charges = StudentCharge::query()->with(['student.user', 'student.program', 'feeItem', 'term'])->withSum(['payments as payments_sum_amount' => fn ($query) => $query->where('status', 'issued')], 'amount')->latest()->limit(100)->get();
        $fees = FeeItem::query()->with('term')->latest()->limit(100)->get();
        $outstanding = DB::table('student_charges')->selectRaw("COALESCE(SUM(student_charges.amount - COALESCE((SELECT SUM(amount) FROM student_payments WHERE student_payments.student_charge_id = student_charges.id AND student_payments.status = 'issued'), 0)), 0) as total")->value('total');
        $overdue = DB::table('student_charges')->whereNotNull('due_on')->whereDate('due_on', '<', today())
            ->selectRaw("COALESCE(SUM(student_charges.amount - COALESCE((SELECT SUM(amount) FROM student_payments WHERE student_payments.student_charge_id = student_charges.id AND student_payments.status = 'issued'), 0)), 0) as total")->value('total');
        $openCharges = StudentCharge::query()->whereRaw("amount > (SELECT COALESCE(SUM(amount), 0) FROM student_payments WHERE student_payments.student_charge_id = student_charges.id AND student_payments.status = 'issued')")->count();

        return Inertia::render('accounting/ledger', [
            'summary' => [
                'outstanding' => (string) $outstanding,
                'overdue' => (string) $overdue,
                'collectedThisMonth' => (string) StudentPayment::query()->where('status', 'issued')->whereBetween('received_on', [now()->startOfMonth()->toDateString(), today()->toDateString()])->sum('amount'),
                'openCharges' => $openCharges,
            ],
            'charges' => $charges->map(fn (StudentCharge $charge): array => [
                'id' => $charge->id,
                'student' => $charge->student->user->name,
                'studentNumber' => $charge->student->student_number,
                'programId' => $charge->student->program_id,
                'program' => $charge->student->program->code.' - '.$charge->student->program->name,
                'feeItemId' => $charge->fee_item_id,
                'feeCode' => $charge->feeItem?->code,
                'feeName' => $charge->feeItem?->name ?? $charge->description,
                'description' => $charge->description,
                'term' => $charge->term?->name,
                'amount' => $charge->amount,
                'paid' => number_format((float) ($charge->payments_sum_amount ?? 0), 2, '.', ''),
                'dueOn' => $charge->due_on?->toDateString(),
                'status' => $this->chargeStatus((float) $charge->amount, (float) ($charge->payments_sum_amount ?? 0), $charge->due_on?->toDateString()),
            ]),
            'fees' => $fees->map(fn (FeeItem $fee): array => ['id' => $fee->id, 'code' => $fee->code, 'name' => $fee->name, 'amount' => $fee->amount, 'term' => $fee->term?->name, 'termId' => $fee->academic_term_id, 'dueOn' => $fee->due_on?->toDateString(), 'active' => $fee->is_active]),
            'students' => Student::query()->with('user')->where('status', 'active')->orderBy('student_number')->limit(500)->get()
                ->map(fn (Student $student): array => ['id' => $student->id, 'name' => $student->user->name, 'number' => $student->student_number]),
            'terms' => AcademicTerm::query()->orderByDesc('starts_on')->limit(100)->get(['id', 'name'])->map(fn (AcademicTerm $term): array => ['id' => $term->id, 'name' => $term->name]),
            'payments' => StudentPayment::query()->with(['charge.student.user', 'recorder'])->latest('received_on')->latest('id')->limit(50)->get()
                ->map(fn (StudentPayment $payment): array => ['id' => $payment->id, 'student' => $payment->charge->student->user->name, 'studentNumber' => $payment->charge->student->student_number, 'description' => $payment->charge->description, 'amount' => $payment->amount, 'method' => $payment->method, 'reference' => $payment->reference, 'receiptNo' => $payment->official_receipt_no, 'receivedOn' => $payment->received_on->toDateString(), 'status' => $payment->status, 'cashierId' => $payment->recorded_by, 'cashier' => $payment->recorder->name, 'cancellationReason' => $payment->cancellation_reason]),
            'cashiers' => User::role(Role::AccountingStaff->value)->where('is_active', true)->orderBy('name')->get(['id', 'name'])->map(fn (User $cashier): array => ['id' => $cashier->id, 'name' => $cashier->name]),
            'booklets' => ReceiptBooklet::query()->with('cashier')->latest()->limit(200)->get()->map(fn (ReceiptBooklet $booklet): array => [
                'id' => $booklet->id, 'code' => $booklet->booklet_code, 'cashierId' => $booklet->cashier_id, 'cashier' => $booklet->cashier->name,
                'prefix' => $booklet->prefix, 'startNumber' => $booklet->start_number, 'endNumber' => $booklet->end_number,
                'nextNumber' => $booklet->next_number, 'padding' => $booklet->number_padding, 'status' => $booklet->status,
                'availableNumbers' => $booklet->availableNumbers()->orderBy('serial_number')->pluck('serial_number'),
            ]),
            'myBooklets' => ReceiptBooklet::query()->where('cashier_id', $request->user()->id)->where('status', 'active')->orderBy('id')->get()
                ->map(fn (ReceiptBooklet $booklet): array => ['id' => $booklet->id, 'code' => $booklet->booklet_code, 'prefix' => $booklet->prefix, 'nextNumber' => $booklet->next_number, 'endNumber' => $booklet->end_number, 'padding' => $booklet->number_padding, 'availableNumbers' => $booklet->availableNumbers()->orderBy('serial_number')->pluck('serial_number')]),
            'programs' => Program::query()->where('status', 'active')->orderBy('name')->get(['id', 'code', 'name'])->map(fn (Program $program): array => ['id' => $program->id, 'label' => $program->code.' · '.$program->name]),
        ]);
    }

    public function storeReceiptBooklet(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'booklet_code' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:receipt_booklets,booklet_code'],
            'cashier_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'prefix' => ['nullable', 'string', 'max:30'],
            'start_number' => ['required', 'integer', 'min:1', 'max:999999999999'],
            'end_number' => ['required', 'integer', 'gte:start_number', 'max:999999999999'],
            'number_padding' => ['required', 'integer', 'min:1', 'max:12'],
        ]);
        if (! User::query()->whereKey($data['cashier_id'])->where('is_active', true)->whereHas('roles', fn ($query) => $query->where('name', Role::AccountingStaff->value))->exists()) {
            throw ValidationException::withMessages(['cashier_id' => 'Select an active Accounting Staff account as cashier.']);
        }
        $prefix = $data['prefix'] ?? '';
        $overlaps = ReceiptBooklet::query()->where('prefix', $prefix)
            ->where('start_number', '<=', $data['end_number'])->where('end_number', '>=', $data['start_number'])->exists();
        if ($overlaps) {
            throw ValidationException::withMessages(['start_number' => 'This OR serial range overlaps an existing booklet with the same prefix.']);
        }
        $booklet = ReceiptBooklet::query()->create([
            ...$data, 'prefix' => $prefix, 'next_number' => $data['start_number'], 'status' => 'active',
        ]);
        AuditLog::record($request->user(), 'accounting.receipt_booklet_created', 'receipt_booklet', 'Official receipt booklet assigned to a cashier.', [
            'booklet_id' => $booklet->id, 'booklet_code' => $booklet->booklet_code, 'cashier_id' => $booklet->cashier_id,
            'prefix' => $booklet->prefix, 'start_number' => $booklet->start_number, 'end_number' => $booklet->end_number,
        ]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'OR booklet saved and assigned to the cashier.']);

        return back();
    }

    public function closeReceiptBooklet(Request $request, ReceiptBooklet $booklet): RedirectResponse
    {
        if ($booklet->status !== 'active') {
            throw ValidationException::withMessages(['booklet' => 'Only an active booklet can be closed.']);
        }
        $booklet->update(['status' => 'closed']);
        AuditLog::record($request->user(), 'accounting.receipt_booklet_closed', 'receipt_booklet', 'Official receipt booklet closed.', ['booklet_id' => $booklet->id, 'booklet_code' => $booklet->booklet_code, 'next_number' => $booklet->next_number]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'OR booklet closed. Unused serials will not be issued.']);

        return back();
    }

    public function storeFee(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', 'unique:fee_items,code'],
            'name' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'due_on' => ['nullable', 'date'],
        ]);
        $data['created_by'] = $request->user()->id;
        $data['is_active'] = true;
        $fee = FeeItem::query()->create($data);
        AuditLog::record($request->user(), 'accounting.fee_created', 'fee_item', 'Fee schedule created.', ['fee_id' => $fee->id, 'code' => $fee->code]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fee schedule created.']);

        return back();
    }

    public function storeCharge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'student_id' => ['required', 'integer', Rule::exists('students', 'id')->where('status', 'active')],
            'fee_item_id' => ['required', 'integer', Rule::exists('fee_items', 'id')->where('is_active', true), Rule::unique('student_charges', 'fee_item_id')->where('student_id', $request->input('student_id'))],
            'due_on' => ['nullable', 'date'],
        ]);
        $fee = FeeItem::query()->findOrFail($data['fee_item_id']);
        $charge = StudentCharge::query()->create([
            'student_id' => $data['student_id'], 'fee_item_id' => $fee->id, 'academic_term_id' => $fee->academic_term_id,
            'description' => $fee->name, 'amount' => $fee->amount, 'due_on' => $data['due_on'] ?? $fee->due_on, 'billed_by' => $request->user()->id,
        ]);
        AuditLog::record($request->user(), 'accounting.charge_created', 'student_charge', 'Student charge issued.', ['charge_id' => $charge->id, 'student_id' => $charge->student_id, 'amount' => $charge->amount]);
        $charge->student->user->notify(new SubjectActivityNotification(['title' => 'New student bill', 'message' => $charge->description.' was added to your account.', 'url' => '/student/finance', 'activity' => 'billing']));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Charge added to the student ledger.']);

        return back();
    }

    public function toggleFee(Request $request, FeeItem $fee): RedirectResponse
    {
        $fee->update(['is_active' => ! $fee->is_active]);
        AuditLog::record($request->user(), 'accounting.fee_status_updated', 'fee_item', 'Fee schedule status updated.', ['fee_id' => $fee->id, 'is_active' => $fee->is_active]);

        return back();
    }

    public function updateFee(Request $request, FeeItem $fee): RedirectResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:40', 'alpha_dash', Rule::unique('fee_items', 'code')->ignore($fee->id)],
            'name' => ['required', 'string', 'max:150'],
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'academic_term_id' => ['nullable', 'integer', 'exists:academic_terms,id'],
            'due_on' => ['nullable', 'date'],
        ]);
        $fee->update($data);
        AuditLog::record($request->user(), 'accounting.fee_updated', 'fee_item', 'Fee schedule updated.', ['fee_id' => $fee->id, 'code' => $fee->code]);
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Fee schedule updated. Existing student bills are unchanged.']);

        return back();
    }

    public function storeBulkCharge(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'program_id' => ['required', 'integer', Rule::exists('programs', 'id')->where('status', 'active')],
            'fee_item_id' => ['required', 'integer', Rule::exists('fee_items', 'id')->where('is_active', true)],
            'due_on' => ['nullable', 'date'],
        ]);

        [$created, $skipped] = DB::transaction(function () use ($request, $data): array {
            $fee = FeeItem::query()->where('is_active', true)->lockForUpdate()->findOrFail($data['fee_item_id']);
            $studentIds = Student::query()->where('program_id', $data['program_id'])->where('status', 'active')
                ->whereHas('enrollments', fn ($query) => $query->where('status', 'enrolled')->when($fee->academic_term_id, fn ($query) => $query->whereHas('offering', fn ($query) => $query->where('academic_term_id', $fee->academic_term_id))))
                ->pluck('id')->all();
            if ($studentIds === []) {
                throw ValidationException::withMessages(['program_id' => 'No active, enrolled students were found for this program and fee term.']);
            }
            $existingIds = StudentCharge::query()->where('fee_item_id', $fee->id)->whereIn('student_id', $studentIds)->pluck('student_id')->all();
            $newIds = array_values(array_diff($studentIds, $existingIds));
            $now = now();
            StudentCharge::query()->insert(array_map(fn (int $studentId): array => [
                'student_id' => $studentId, 'fee_item_id' => $fee->id, 'academic_term_id' => $fee->academic_term_id,
                'description' => $fee->name, 'amount' => $fee->amount, 'due_on' => $data['due_on'] ?? $fee->due_on,
                'billed_by' => $request->user()->id, 'created_at' => $now, 'updated_at' => $now,
            ], $newIds));
            $charges = StudentCharge::query()->with('student.user')->where('fee_item_id', $fee->id)->whereIn('student_id', $newIds)->get();
            foreach ($charges as $charge) {
                $charge->student->user->notify(new SubjectActivityNotification(['title' => 'New student bill', 'message' => $charge->description.' was added to your account.', 'url' => '/student/finance', 'activity' => 'billing']));
            }
            AuditLog::record($request->user(), 'accounting.bulk_charges_created', 'student_charge', 'Bulk student charges issued.', ['fee_id' => $fee->id, 'program_id' => $data['program_id'], 'created_count' => count($newIds), 'skipped_duplicate_count' => count($existingIds)]);

            return [count($newIds), count($existingIds)];
        });

        Inertia::flash('toast', ['type' => 'success', 'message' => "Bulk billing complete: {$created} bill(s) issued; {$skipped} already-issued bill(s) skipped."]);

        return back();
    }

    public function storePayment(Request $request, StudentCharge $charge): RedirectResponse
    {
        $data = $request->validate([
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:0.01', 'max:9999999999.99'],
            'method' => ['required', Rule::in(['cash', 'bank_transfer', 'gcash', 'card', 'check', 'other'])],
            'reference' => ['nullable', 'string', 'max:100', 'unique:student_payments,reference'],
            'receipt_booklet_id' => ['required', 'integer', 'exists:receipt_booklets,id'],
            'official_receipt_no' => ['nullable', 'string', 'max:40'],
            'received_on' => ['required', 'date', 'before_or_equal:today'],
        ]);

        DB::transaction(function () use ($request, $charge, $data): void {
            $locked = StudentCharge::query()->lockForUpdate()->findOrFail($charge->id);
            $booklet = ReceiptBooklet::query()->whereKey($data['receipt_booklet_id'])->where('cashier_id', $request->user()->id)->lockForUpdate()->first();
            if (! $booklet || $booklet->status !== 'active') {
                throw ValidationException::withMessages(['receipt_booklet_id' => 'Select an active OR booklet assigned to your cashier account.']);
            }
            $enteredReceiptNo = trim($data['official_receipt_no'] ?? '');
            $receiptSerial = null;
            if ($enteredReceiptNo !== '') {
                if (! str_starts_with($enteredReceiptNo, $booklet->prefix)) {
                    throw ValidationException::withMessages(['official_receipt_no' => 'Enter an OR number from the selected booklet.']);
                }
                $serialText = substr($enteredReceiptNo, strlen($booklet->prefix));
                if (! ctype_digit($serialText)) {
                    throw ValidationException::withMessages(['official_receipt_no' => 'Enter a valid numeric serial from the selected booklet.']);
                }
                $receiptSerial = (int) $serialText;
                if ($receiptSerial < $booklet->start_number || $receiptSerial > $booklet->end_number || $booklet->formatNumber($receiptSerial) !== $enteredReceiptNo) {
                    throw ValidationException::withMessages(['official_receipt_no' => 'The OR number must be within the selected booklet range and match its format.']);
                }
            } elseif ($booklet->next_number <= $booklet->end_number) {
                $receiptSerial = $booklet->next_number;
            } else {
                $receiptSerial = $booklet->availableNumbers()->orderBy('serial_number')->lockForUpdate()->value('serial_number');
            }

            if ($receiptSerial === null) {
                throw ValidationException::withMessages(['receipt_booklet_id' => 'This OR booklet has no unused serials remaining.']);
            }

            $returnedSerial = $booklet->availableNumbers()->where('serial_number', $receiptSerial)->lockForUpdate()->first();
            $isNextSerial = $receiptSerial === $booklet->next_number;
            if (! $isNextSerial && ! $returnedSerial) {
                $next = $booklet->next_number <= $booklet->end_number ? $booklet->formatNumber($booklet->next_number) : 'none';
                throw ValidationException::withMessages(['official_receipt_no' => "Use the next serial ({$next}) or a serial returned after an OR was deleted."]);
            }
            if (StudentPayment::query()->where('official_receipt_no', $booklet->formatNumber($receiptSerial))->exists()) {
                throw ValidationException::withMessages(['official_receipt_no' => 'This OR number is already recorded in the system.']);
            }
            $paid = (float) $locked->payments()->where('status', 'issued')->sum('amount');
            $balance = round((float) $locked->amount - $paid, 2);
            if ($balance <= 0 || (float) $data['amount'] > $balance) {
                throw ValidationException::withMessages(['amount' => 'Payment cannot exceed the outstanding balance.']);
            }
            $issuedReceiptNo = $booklet->formatNumber($receiptSerial);
            $payment = $locked->payments()->create([...$data, 'official_receipt_no' => $issuedReceiptNo, 'receipt_booklet_id' => $booklet->id, 'recorded_by' => $request->user()->id]);
            if ($returnedSerial) {
                $returnedSerial->delete();
            }
            if ($isNextSerial) {
                $booklet->next_number++;
            }
            $booklet->status = $booklet->next_number > $booklet->end_number && ! $booklet->availableNumbers()->exists() ? 'exhausted' : 'active';
            $booklet->save();
            AuditLog::record($request->user(), 'accounting.payment_recorded', 'student_payment', 'Student payment recorded.', ['payment_id' => $payment->id, 'charge_id' => $locked->id, 'amount' => $payment->amount, 'reference' => $payment->reference, 'official_receipt_no' => $payment->official_receipt_no]);
            $locked->student->user->notify(new SubjectActivityNotification(['title' => 'Payment recorded', 'message' => 'A payment of ₱'.number_format((float) $payment->amount, 2).' was posted to '.$locked->description.'.', 'url' => '/student/finance', 'activity' => 'billing']));
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Payment recorded. The student balance has been updated.']);

        return back();
    }

    public function cancelPayment(Request $request, StudentPayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        DB::transaction(function () use ($request, $payment, $data): void {
            $locked = StudentPayment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($locked->status !== 'issued') {
                throw ValidationException::withMessages(['reason' => 'This OR has already been cancelled.']);
            }
            $locked->update(['status' => 'cancelled', 'cancelled_at' => now(), 'cancelled_by' => $request->user()->id, 'cancellation_reason' => $data['reason']]);
            AuditLog::record($request->user(), 'accounting.receipt_cancelled', 'student_payment', 'Official receipt cancelled.', ['payment_id' => $locked->id, 'official_receipt_no' => $locked->official_receipt_no, 'amount' => $locked->amount, 'reason' => $data['reason']]);
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => 'OR cancelled. It remains in the records and no longer applies to the student balance.']);

        return back();
    }

    public function deletePayment(Request $request, StudentPayment $payment): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'min:5', 'max:255']]);
        $serialReturned = DB::transaction(function () use ($request, $payment, $data): bool {
            $locked = StudentPayment::query()->lockForUpdate()->findOrFail($payment->id);
            $booklet = $locked->receipt_booklet_id
                ? ReceiptBooklet::query()->lockForUpdate()->find($locked->receipt_booklet_id)
                : null;
            $returnedNumber = null;
            if ($booklet && str_starts_with($locked->official_receipt_no, $booklet->prefix)) {
                $serial = substr($locked->official_receipt_no, strlen($booklet->prefix));
                if (ctype_digit($serial) && (int) $serial >= $booklet->start_number && (int) $serial <= $booklet->end_number) {
                    $returnedNumber = (int) $serial;
                }
            }
            AuditLog::record($request->user(), 'accounting.receipt_deleted', 'student_payment', 'Official receipt record permanently deleted.', [
                'payment_id' => $locked->id,
                'official_receipt_no' => $locked->official_receipt_no,
                'student_charge_id' => $locked->student_charge_id,
                'amount' => $locked->amount,
                'status' => $locked->status,
                'reason' => $data['reason'],
                'booklet_serial_returned' => $returnedNumber !== null,
            ]);
            $locked->delete();

            if ($booklet && $returnedNumber !== null) {
                $booklet->availableNumbers()->firstOrCreate(
                    ['serial_number' => $returnedNumber],
                    ['returned_by' => $request->user()->id, 'reason' => $data['reason']],
                );
                if ($booklet->status === 'exhausted') {
                    $booklet->status = 'active';
                }
                $booklet->save();
            }

            return $returnedNumber !== null;
        });
        Inertia::flash('toast', ['type' => 'success', 'message' => $serialReturned
            ? 'OR permanently deleted. Its serial is available again in the booklet.'
            : 'OR permanently deleted and removed from the student balance.']);

        return back();
    }

    private function chargeStatus(float $amount, float $paid, ?string $dueOn): string
    {
        if ($paid >= $amount) {
            return 'paid';
        }

        return $paid > 0 ? 'partial' : ($dueOn !== null && $dueOn < today()->toDateString() ? 'overdue' : 'unpaid');
    }
}
