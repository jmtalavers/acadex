<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_announcement_id', 'user_id', 'reaction'])]
class CourseAnnouncementReaction extends Model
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
}
