<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property int|null $actor_user_id
 * @property string $event
 * @property string $subject
 * @property string $reason
 * @property array<string, mixed> $metadata
 * @property Carbon $created_at
 */
class AuditLog extends Model
{
    public $timestamps = false;

    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['metadata' => 'array', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<User, $this> */
    public function actor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'actor_user_id');
    }

    /** @param array<string, mixed> $metadata */
    public static function record(?User $actor, string $event, string $subject, string $reason, array $metadata): void
    {
        $entry = new self;
        $entry->actor_user_id = $actor?->id;
        $entry->event = $event;
        $entry->subject = $subject;
        $entry->reason = $reason;
        $entry->metadata = ['actor_id' => $actor?->id, ...$metadata];
        $entry->save();
    }
}
