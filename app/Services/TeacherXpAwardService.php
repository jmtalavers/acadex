<?php

namespace App\Services;

use App\Models\AuditLog;
use App\Models\CapybaraXpTransaction;
use App\Models\CourseOffering;
use App\Models\Enrollment;
use App\Models\Faculty;
use App\Models\Student;
use App\Models\StudentPet;
use App\Models\TeacherXpAward;
use App\Models\User;
use App\Notifications\SubjectActivityNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TeacherXpAwardService
{
    public function __construct(private readonly CapybaraProgressionService $progression) {}

    /** @param list<int> $studentIds */
    public function award(
        User $teacher,
        int $offeringId,
        array $studentIds,
        string $activity,
        string $reason,
        string $idempotencyKey,
    ): TeacherXpAward {
        $activityDetails = config("capybara-world.activities.{$activity}");
        if (! is_array($activityDetails)) {
            throw ValidationException::withMessages(['activity' => 'Choose a valid classroom activity.']);
        }

        $studentIds = array_values(array_unique(array_map('intval', $studentIds)));
        sort($studentIds);
        $limits = config('capybara-world.teacher_limits');
        if (count($studentIds) > (int) $limits['max_students_per_award']) {
            throw ValidationException::withMessages(['student_ids' => 'The student selection is over the per-award limit.']);
        }

        return DB::transaction(function () use ($teacher, $offeringId, $studentIds, $activity, $activityDetails, $reason, $idempotencyKey, $limits): TeacherXpAward {
            $faculty = Faculty::query()->where('user_id', $teacher->id)->lockForUpdate()->firstOrFail();
            $existing = TeacherXpAward::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing !== null) {
                abort_unless($existing->awarded_by === $teacher->id, 404);

                return $existing;
            }

            $offering = CourseOffering::query()
                ->where('faculty_id', $faculty->id)
                ->lockForUpdate()
                ->findOrFail($offeringId);
            $enrollments = Enrollment::query()
                ->where('course_offering_id', $offering->id)
                ->whereIn('status', ['enrolled'])
                ->whereIn('student_id', $studentIds)
                ->orderBy('student_id')
                ->lockForUpdate()
                ->get();

            if ($studentIds === [] || $enrollments->pluck('student_id')->map(fn ($id): int => (int) $id)->all() !== $studentIds) {
                throw ValidationException::withMessages(['student_ids' => 'Select only currently enrolled students from this assigned class.']);
            }

            $xpEach = (int) $activityDetails['xp'];
            $totalToday = (int) TeacherXpAward::query()
                ->where('awarded_by', $teacher->id)
                ->whereDate('created_at', today())
                ->selectRaw('COALESCE(SUM(xp_per_student * student_count), 0) as total')
                ->value('total');
            $batchXp = $xpEach * count($studentIds);
            if ($totalToday + $batchXp > (int) $limits['daily_total_xp']) {
                throw ValidationException::withMessages(['student_ids' => 'This award would exceed your daily XP limit.']);
            }

            $pets = [];
            foreach ($studentIds as $studentId) {
                $student = Student::query()->findOrFail($studentId);
                $pets[$studentId] = $this->progression->petFor($student);
            }
            $lockedPets = StudentPet::query()
                ->whereIn('student_id', $studentIds)
                ->orderBy('student_id')
                ->lockForUpdate()
                ->get()
                ->keyBy('student_id');
            $petIds = $lockedPets->pluck('id')->all();
            $dailyPerStudent = CapybaraXpTransaction::query()
                ->whereIn('student_pet_id', $petIds)
                ->where('type', 'award')
                ->whereDate('created_at', today())
                ->whereHas('award', fn ($query) => $query->where('awarded_by', $teacher->id))
                ->selectRaw('student_pet_id, COALESCE(SUM(xp_delta), 0) as total')
                ->groupBy('student_pet_id')
                ->pluck('total', 'student_pet_id');

            foreach ($lockedPets as $pet) {
                if ((int) ($dailyPerStudent[$pet->id] ?? 0) + $xpEach > (int) $limits['daily_per_student_xp']) {
                    throw ValidationException::withMessages(['student_ids' => 'One or more students would exceed your daily per-student award limit.']);
                }
            }

            $award = TeacherXpAward::query()->create([
                'faculty_id' => $faculty->id,
                'awarded_by' => $teacher->id,
                'course_offering_id' => $offering->id,
                'idempotency_key' => $idempotencyKey,
                'activity' => $activity,
                'reason' => trim($reason),
                'xp_per_student' => $xpEach,
                'student_count' => count($studentIds),
            ]);

            foreach ($studentIds as $studentId) {
                $pet = $lockedPets->get($studentId);
                $transaction = $this->progression->applyXpChange($pet, $award, $teacher, $xpEach, 'award', trim($reason));
                $student = $pets[$studentId]->student()->with('user')->firstOrFail();
                $levelMessage = $transaction->level_after > $transaction->level_before
                    ? ' Your capybara reached level '.$transaction->level_after.'.'
                    : '';
                $student->user?->notify(new SubjectActivityNotification([
                    'title' => 'Capybara XP awarded',
                    'message' => $xpEach.' XP for '.$activityDetails['label'].'. '.$reason.$levelMessage,
                    'url' => '/student/capybara-world',
                    'activity' => 'capybara-xp',
                ]));
            }

            AuditLog::record($teacher, 'capybara.xp.awarded', 'teacher_xp_award', trim($reason), [
                'award_id' => $award->id,
                'course_offering_id' => $offering->id,
                'activity' => $activity,
                'student_count' => count($studentIds),
                'xp_per_student' => $xpEach,
            ]);

            return $award;
        }, 3);
    }

    public function reverse(CapybaraXpTransaction $transaction, User $admin, string $reason): CapybaraXpTransaction
    {
        return DB::transaction(function () use ($transaction, $admin, $reason): CapybaraXpTransaction {
            $original = CapybaraXpTransaction::query()->lockForUpdate()->findOrFail($transaction->id);
            if ($original->type !== 'award') {
                throw ValidationException::withMessages(['reason' => 'Only an original teacher award can be reversed.']);
            }
            if ($original->reversal()->exists()) {
                throw ValidationException::withMessages(['reason' => 'This XP award has already been reversed.']);
            }

            $pet = StudentPet::query()->lockForUpdate()->findOrFail($original->student_pet_id);
            if ($pet->total_xp < $original->xp_delta) {
                throw ValidationException::withMessages(['reason' => 'The award cannot be reversed without making XP negative.']);
            }

            $reversal = $this->progression->applyXpChange(
                $pet,
                $original->award,
                $admin,
                -$original->xp_delta,
                'reversal',
                trim($reason),
                $original,
            );
            AuditLog::record($admin, 'capybara.xp.reversed', 'capybara_xp_transaction', trim($reason), [
                'transaction_id' => $original->id,
                'reversal_id' => $reversal->id,
                'student_pet_id' => $pet->id,
                'xp_delta' => $reversal->xp_delta,
            ]);

            $pet->student()->with('user')->firstOrFail()->user?->notify(new SubjectActivityNotification([
                'title' => 'Capybara XP award corrected',
                'message' => 'An administrator corrected an XP award. '.$reason,
                'url' => '/student/capybara-world',
                'activity' => 'capybara-xp',
            ]));

            return $reversal;
        }, 3);
    }
}
