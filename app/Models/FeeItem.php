<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name', 'amount', 'academic_term_id', 'due_on', 'is_active', 'created_by'])]
class FeeItem extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_on' => 'date', 'is_active' => 'boolean'];
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function charges(): HasMany
    {
        return $this->hasMany(StudentCharge::class);
    }
}
