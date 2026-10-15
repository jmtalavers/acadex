<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property string $title
 * @property string $body
 * @property string $category
 * @property Carbon|null $published_at
 * @property Carbon|null $expires_at
 * @property Carbon|null $notification_sent_at
 */
#[Fillable(['title', 'body', 'category', 'published_at', 'expires_at', 'notification_sent_at'])]
class CampusAnnouncement extends Model
{
    protected $table = 'announcements';

    protected function casts(): array
    {
        return ['published_at' => 'datetime', 'expires_at' => 'datetime', 'notification_sent_at' => 'datetime'];
    }

    /** @return HasMany<CampusAnnouncementImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(CampusAnnouncementImage::class, 'announcement_id')->orderBy('position')->orderBy('id');
    }
}
