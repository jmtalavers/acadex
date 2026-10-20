<?php

namespace App\Http\Controllers;

use App\Models\CampusAnnouncementImage;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampusAnnouncementImageController extends Controller
{
    public function show(CampusAnnouncementImage $image): StreamedResponse
    {
        return Storage::disk('local')->response($image->path, $image->alt_text ?? 'Acadex announcement image', [
            'Content-Disposition' => 'inline',
            'Cache-Control' => 'private, max-age=3600',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
