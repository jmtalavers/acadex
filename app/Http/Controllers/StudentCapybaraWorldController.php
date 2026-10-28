<?php

namespace App\Http\Controllers;

use App\Events\CapybaraWorldAction;
use App\Http\Requests\StoreCapybaraWorldActionRequest;
use App\Http\Requests\UpdateCapybaraPreferencesRequest;
use App\Models\Student;
use App\Services\CapybaraProgressionService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response as HttpResponse;
use Inertia\Inertia;
use Inertia\Response;

class StudentCapybaraWorldController extends Controller
{
    public function action(StoreCapybaraWorldActionRequest $request, CapybaraProgressionService $progression): HttpResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->where('status', 'active')->firstOrFail();
        $pet = $progression->petFor($student);

        if (! $pet->is_visible) {
            return response()->noContent();
        }

        $action = $request->validated();

        broadcast(new CapybaraWorldAction(
            petId: $pet->id,
            action: $action['action'],
            x: isset($action['x']) ? (float) $action['x'] : null,
            y: isset($action['y']) ? (float) $action['y'] : null,
        ));

        return response()->noContent();
    }

    public function index(Request $request, CapybaraProgressionService $progression): Response
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $ownPet = $progression->petFor($student);
        $recentTransactions = $ownPet->transactions()
            ->with('award')
            ->where('created_at', '>=', now()->subMinutes(3))
            ->latest('id')
            ->limit(4)
            ->get();
        $xpAtLevel = CapybaraProgressionService::requiredTotalXp($ownPet->level);

        return Inertia::render('student/capybara-world', [
            'me' => [
                'petId' => $ownPet->id,
                'name' => $student->user->name,
                'characterStyle' => $student->gender === 'female' ? 'female' : ($student->gender === 'male' ? 'male' : 'neutral'),
                'level' => $ownPet->level,
                'totalXp' => $ownPet->total_xp,
                'xpInLevel' => $ownPet->total_xp - $xpAtLevel,
                'xpForNextLevel' => CapybaraProgressionService::requiredTotalXp($ownPet->level + 1) - $xpAtLevel,
                'appearance' => CapybaraProgressionService::stageForLevel($ownPet->level),
                'unlocks' => $ownPet->appearanceUnlocks->pluck('unlock_key')->all(),
                'isVisible' => $ownPet->is_visible,
                'showDisplayName' => $ownPet->show_display_name,
            ],
            'recentGrowth' => $recentTransactions->map(fn ($transaction): array => [
                'id' => $transaction->id,
                'xp' => $transaction->xp_delta,
                'activity' => config("capybara-world.activities.{$transaction->award?->activity}.label", 'XP adjustment'),
                'level' => $transaction->level_after,
                'leveledUp' => $transaction->level_after > $transaction->level_before,
                'date' => $transaction->created_at?->timezone(config('app.timezone'))->format('g:i A'),
            ])->all(),
        ]);
    }

    public function preferences(UpdateCapybaraPreferencesRequest $request, CapybaraProgressionService $progression): RedirectResponse
    {
        $student = Student::query()->where('user_id', $request->user()->id)->firstOrFail();
        $pet = $progression->petFor($student);
        $pet->forceFill($request->validated())->save();
        Inertia::flash('toast', ['type' => 'success', 'message' => 'Playground privacy settings saved.']);

        return back();
    }
}
