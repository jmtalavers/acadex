<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['student_id', 'fee_item_id', 'academic_term_id', 'description', 'amount', 'due_on', 'billed_by'])]
class StudentCharge extends Model
{
    protected function casts(): array
    {
        return ['amount' => 'decimal:2', 'due_on' => 'date'];
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function feeItem(): BelongsTo
    {
        return $this->belongsTo(FeeItem::class);
    }

    public function term(): BelongsTo
    {
        return $this->belongsTo(AcademicTerm::class, 'academic_term_id');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(StudentPayment::class);
    }
}
