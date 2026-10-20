<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['receipt_booklet_id', 'serial_number', 'returned_by', 'reason'])]
class AvailableReceiptBookletNumber extends Model
{
    protected function casts(): array
    {
        return ['serial_number' => 'integer'];
    }

    public function booklet(): BelongsTo
    {
        return $this->belongsTo(ReceiptBooklet::class, 'receipt_booklet_id');
    }
}
