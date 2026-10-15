<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function __invoke(): Response
    {
        return Inertia::render('admin/audit', [
            'entries' => AuditLog::query()->with('actor:id,name')->orderByDesc('id')->paginate(20)->through(fn (AuditLog $entry): array => [
                'id' => $entry->id, 'actor' => $entry->actor->name ?? 'Console / former account',
                'event' => $entry->event, 'subject' => $entry->subject,
                'reason' => $entry->reason, 'metadata' => $entry->metadata,
                'created_at' => $entry->created_at->toIso8601String(),
            ]),
        ]);
    }
}
