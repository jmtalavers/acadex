<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['student_charge_id', 'amount', 'method', 'reference', 'received_on', 'recorded_by', 'official_receipt_no', 'receipt_booklet_id', 'status', 'cancelled_at', 'cancelled_by', 'cancellation_reason'])]
class StudentPayment extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'received_on' => 'date', 'cancelled_at' => 'datetime'];
    }

    public function charge(): BelongsTo
    {
        return $this->belongsTo(StudentCharge::class, 'student_charge_id');
    }

    public function recorder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by');
    }

    public function canceller(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }

    public function receiptBooklet(): BelongsTo
    {
        return $this->belongsTo(ReceiptBooklet::class);
    }
}
