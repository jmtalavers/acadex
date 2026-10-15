<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

/** @property int $id
 * @property int $course_offering_id
 * @property int $faculty_id
 * @property string $title
 * @property string $body
 * @property string $post_type
 * @property string|null $resource_url
 * @property Carbon|null $published_at
 * @property Carbon|null $created_at
 */
#[Fillable(['course_offering_id', 'faculty_id', 'title', 'body', 'post_type', 'resource_url', 'published_at'])]
class CourseAnnouncement extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    /** @return BelongsTo<CourseOffering, $this> */
    public function offering(): BelongsTo
    {
        return $this->belongsTo(CourseOffering::class, 'course_offering_id');
    }

    /** @return BelongsTo<Faculty, $this> */
    public function faculty(): BelongsTo
    {
        return $this->belongsTo(Faculty::class);
    }

    /** @return HasMany<CourseAnnouncementComment, $this> */
    public function comments(): HasMany
    {
        return $this->hasMany(CourseAnnouncementComment::class)->orderBy('created_at');
    }

    /** @return HasMany<CourseAnnouncementReaction, $this> */
    public function reactions(): HasMany
    {
        return $this->hasMany(CourseAnnouncementReaction::class);
    }

    /** @return HasMany<CourseAnnouncementImage, $this> */
    public function images(): HasMany
    {
        return $this->hasMany(CourseAnnouncementImage::class)->orderBy('position')->orderBy('id');
    }
}
