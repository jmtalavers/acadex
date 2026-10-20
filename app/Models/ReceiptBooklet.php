<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['booklet_code', 'cashier_id', 'prefix', 'start_number', 'end_number', 'next_number', 'number_padding', 'status'])]
class ReceiptBooklet extends Model
{
    protected function casts(): array
    {
        return [
            'start_number' => 'integer',
            'end_number' => 'integer',
            'next_number' => 'integer',
            'number_padding' => 'integer',
        ];
    }

    public function cashier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cashier_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class);
    }

    public function availableNumbers(): HasMany
    {
        return $this->hasMany(AvailableReceiptBookletNumber::class);
    }

    public function formatNumber(int $number): string
    {
        return $this->prefix.str_pad((string) $number, $this->number_padding, '0', STR_PAD_LEFT);
    }
}
