<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreTeacherXpAwardRequest;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\TeacherXpAward;
use App\Services\CapybaraProgressionService;
use App\Services\TeacherXpAwardService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class FacultyXpAwardController extends Controller
{
    public function index(Request $request): Response
    {
        $faculty = Faculty::query()->where('user_id', $request->user()->id)->firstOrFail();
        $classes = CourseOffering::query()
            ->with(['course', 'academicTerm'])
            ->where('faculty_id', $faculty->id)
            ->orderByDesc('academic_term_id')
            ->get();
        $data = $request->validate(['offering_id' => ['nullable', 'integer']]);
        $selectedId = isset($data['offering_id']) ? (int) $data['offering_id'] : null;
        $selectedOffering = $selectedId === null
            ? null
            : $classes->firstWhere('id', $selectedId);
        abort_if($selectedId !== null && $selectedOffering === null, 404);

        $roster = $selectedOffering === null ? collect() : Enrollment::query()
            ->with(['student.user', 'student.capybara'])
            ->where('course_offering_id', $selectedOffering->id)
            ->where('status', 'enrolled')
            ->orderBy('student_id')
            ->get()
            ->map(fn (Enrollment $enrollment): array => [
                'id' => $enrollment->student_id,
                'name' => $enrollment->student?->user?->name ?? 'Student',
                'level' => $enrollment->student?->capybara?->level ?? 1,
                'appearance' => CapybaraProgressionService::stageForLevel($enrollment->student?->capybara?->level ?? 1),
                'characterStyle' => $enrollment->student?->gender === 'female' ? 'female' : ($enrollment->student?->gender === 'male' ? 'male' : 'neutral'),
            ]);

        $history = TeacherXpAward::query()
            ->with(['offering.course', 'transactions.pet.student.user', 'transactions.reversal'])
            ->where('awarded_by', $request->user()->id)
            ->latest('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (TeacherXpAward $award): array => [
                'id' => $award->id,
                'date' => $award->created_at?->timezone(config('app.timezone'))->format('M j, Y g:i A'),
                'course' => $award->offering?->course?->code.' · '.$award->offering?->course?->title,
                'section' => $award->offering?->section,
                'activity' => config("capybara-world.activities.{$award->activity}.label", 'Classroom activity'),
                'reason' => $award->reason,
                'xpEach' => $award->xp_per_student,
                'students' => $award->transactions->where('type', 'award')->map(fn ($transaction): array => [
                    'name' => $transaction->pet?->student?->user?->name ?? 'Student',
                    'xp' => $transaction->xp_delta,
                    'level' => $transaction->level_after,
                    'appearance' => CapybaraProgressionService::stageForLevel($transaction->level_after),
                    'characterStyle' => $transaction->pet?->student?->gender === 'female' ? 'female' : ($transaction->pet?->student?->gender === 'male' ? 'male' : 'neutral'),
                    'reversed' => $transaction->reversal !== null,
                ])->all(),
            ]);

        return Inertia::render('faculty/xp-awards', [
            'classes' => $classes->map(fn (CourseOffering $class): array => [
                'id' => $class->id,
                'label' => $class->course?->code.' · '.$class->course?->title.' · '.$class->section.' · '.$class->academicTerm?->name,
            ])->all(),
            'selectedOfferingId' => $selectedOffering?->id,
            'roster' => $roster->values()->all(),
            'activities' => collect(config('capybara-world.activities'))->map(fn (array $activity, string $key): array => [
                'key' => $key,
                'label' => $activity['label'],
                'xp' => $activity['xp'],
            ])->values()->all(),
            'limits' => config('capybara-world.teacher_limits'),
            'history' => $history,
        ]);
    }

    public function store(StoreTeacherXpAwardRequest $request, TeacherXpAwardService $awards): RedirectResponse
    {
        $data = $request->validated();
        $award = $awards->award(
            $request->user(),
            (int) $data['offering_id'],
            array_map('intval', $data['student_ids']),
            $data['activity'],
            trim($data['reason']),
            $data['idempotency_key'],
        );
        Inertia::flash('toast', ['type' => 'success', 'message' => 'XP awarded to '.$award->student_count.' student(s).']);

        return redirect()->route('faculty.xp-awards.index', ['offering_id' => $award->course_offering_id]);
    }
}
