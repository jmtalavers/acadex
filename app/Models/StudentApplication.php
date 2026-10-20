<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $user_id
 * @property int $requested_program_id
 * @property string $entry_type
 * @property int $requested_year_level
 * @property string|null $contact_number
 * @property string|null $applicant_note
 * @property string $status
 * @property string|null $registrar_note
 * @property int|null $reviewed_by
 * @property Carbon $submitted_at
 * @property Carbon|null $reviewed_at
 */
#[Fillable(['user_id', 'requested_program_id', 'entry_type', 'requested_year_level', 'contact_number', 'applicant_note', 'status', 'registrar_note', 'reviewed_by', 'submitted_at', 'reviewed_at'])]
class StudentApplication extends Model
{
    protected function casts(): array
    {
        return [
            'requested_year_level' => 'integer',
            'submitted_at' => 'datetime',
            'reviewed_at' => 'datetime',
        ];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<Program, $this> */
    public function requestedProgram(): BelongsTo
    {
        return $this->belongsTo(Program::class, 'requested_program_id');
    }

    /** @return BelongsTo<User, $this> */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
