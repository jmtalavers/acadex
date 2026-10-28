<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\ReverseCapybaraXpAwardRequest;
use App\Models\CapybaraXpTransaction;
use App\Services\TeacherXpAwardService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class CapybaraXpController extends Controller
{
    public function index(): Response
    {
        $transactions = CapybaraXpTransaction::query()
            ->with(['pet.student.user', 'award.offering.course', 'award.teacher', 'reversal'])
            ->where('type', 'award')
            ->latest('id')
            ->paginate(20)
            ->withQueryString()
            ->through(fn (CapybaraXpTransaction $transaction): array => [
                'id' => $transaction->id,
                'student' => $transaction->pet?->student?->user?->name ?? 'Student',
                'teacher' => $transaction->award?->teacher?->name ?? 'Faculty',
                'class' => $transaction->award?->offering?->course?->code.' · '.$transaction->award?->offering?->course?->title.' · '.$transaction->award?->offering?->section,
                'activity' => config("capybara-world.activities.{$transaction->award?->activity}.label", 'Classroom activity'),
                'reason' => $transaction->reason,
                'xp' => $transaction->xp_delta,
                'level' => $transaction->level_after,
                'date' => $transaction->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A'),
                'reversed' => $transaction->reversal !== null,
                'reversalReason' => $transaction->reversal?->reason,
            ]);

        return Inertia::render('admin/capybara-xp', ['transactions' => $transactions]);
    }

    public function reverse(ReverseCapybaraXpAwardRequest $request, CapybaraXpTransaction $transaction, TeacherXpAwardService $awards): RedirectResponse
    {
        $awards->reverse($transaction, $request->user(), trim($request->validated('reason')));
        Inertia::flash('toast', ['type' => 'success', 'message' => 'XP was reversed with a compensating transaction.']);

        return back();
    }
}
