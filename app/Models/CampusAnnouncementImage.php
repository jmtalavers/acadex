<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['announcement_id', 'path', 'alt_text', 'position'])]
class CampusAnnouncementImage extends Model
{
    /** @return BelongsTo<CampusAnnouncement, $this> */
    public function announcement(): BelongsTo
    {
        return $this->belongsTo(CampusAnnouncement::class, 'announcement_id');
    }
}
