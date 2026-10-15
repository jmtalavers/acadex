<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['course_announcement_id', 'path', 'alt_text', 'position'])]
class CourseAnnouncementImage extends Model
{
    /** @return BelongsTo<CourseAnnouncement, $this> */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(CourseAnnouncement::class, 'course_announcement_id');
    }
}
