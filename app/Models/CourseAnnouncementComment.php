<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $course_announcement_id
 * @property int $user_id
 * @property string $body
 * @property Carbon|null $created_at
 */
#[Fillable(['course_announcement_id', 'user_id', 'parent_id', 'body'])]
class CourseAnnouncementComment extends Model
{
    /** @return BelongsTo<CourseAnnouncement, $this> */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(CourseAnnouncement::class, 'course_announcement_id');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<CourseAnnouncementComment, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    /** @return HasMany<CourseAnnouncementComment, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('created_at');
    }
}
