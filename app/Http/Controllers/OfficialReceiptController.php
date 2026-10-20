<?php

namespace App\Http\Controllers;

use App\Models\SchoolSetting;
use App\Models\StudentPayment;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class OfficialReceiptController extends Controller
{
    public function __invoke(Request $request, StudentPayment $payment): Response
    {
        $payment->load('charge.student.user', 'recorder', 'canceller');
        abort_unless($request->user()->can('accounting.view') || $payment->charge->student->user_id === $request->user()->id, 403);

        return Inertia::render('accounting/receipt', [
            'schoolName' => SchoolSetting::branding()['site_name'],
            'receipt' => [
                'number' => $payment->official_receipt_no,
                'date' => $payment->received_on->format('F j, Y'),
                'student' => $payment->charge->student->user->name,
                'studentNumber' => $payment->charge->student->student_number,
                'description' => $payment->charge->description,
                'amount' => $payment->amount,
                'method' => str_replace('_', ' ', $payment->method),
                'reference' => $payment->reference,
                'recordedBy' => $payment->recorder->name,
                'status' => $payment->status,
                'cancellationReason' => $payment->cancellation_reason,
                'cancelledBy' => $payment->canceller?->name,
                'cancelledAt' => $payment->cancelled_at?->format('F j, Y g:i A'),
            ],
        ]);
    }
}
