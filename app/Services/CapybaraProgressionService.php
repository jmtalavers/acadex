<?php

namespace App\Services;

use App\Models\CapybaraAppearanceUnlock;
use App\Models\CapybaraXpTransaction;
use App\Models\Student;
use App\Models\StudentPet;
use App\Models\TeacherXpAward;
use App\Models\User;
use LogicException;

class CapybaraProgressionService
{
    public function petFor(Student $student): StudentPet
    {
        return $student->capybara()->firstOrCreate([]);
    }

    public static function requiredTotalXp(int $level): int
    {
        return 10 * (($level - 1) ** 2);
    }

    public static function levelForTotalXp(int $totalXp): int
    {
        $level = 1;
        while ($totalXp >= self::requiredTotalXp($level + 1)) {
            $level++;
        }

        return $level;
    }

    /** @return array{key: string, name: string, min: int, max: int|null} */
    public static function stageForLevel(int $level): array
    {
        foreach (config('capybara-world.stages', []) as $stage) {
            if ($level >= $stage['min'] && ($stage['max'] === null || $level <= $stage['max'])) {
                return $stage;
            }
        }

        throw new LogicException('No capybara appearance stage is configured for this level.');
    }

    public function applyXpChange(
        StudentPet $pet,
        TeacherXpAward $award,
        User $actor,
        int $delta,
        string $type,
        string $reason,
        ?CapybaraXpTransaction $reverses = null,
    ): CapybaraXpTransaction {
        $levelBefore = $pet->level;
        $xpAfter = $pet->total_xp + $delta;
        if ($xpAfter < 0) {
            throw new LogicException('Capybara XP cannot become negative.');
        }

        $levelAfter = self::levelForTotalXp($xpAfter);
        $pet->forceFill(['total_xp' => $xpAfter, 'level' => $levelAfter])->save();
        $this->syncAppearanceUnlocks($pet, $levelAfter);

        return $pet->transactions()->create([
            'teacher_xp_award_id' => $award->id,
            'actor_user_id' => $actor->id,
            'reverses_transaction_id' => $reverses?->id,
            'type' => $type,
            'xp_delta' => $delta,
            'level_before' => $levelBefore,
            'level_after' => $levelAfter,
            'reason' => $reason,
        ]);
    }

    private function syncAppearanceUnlocks(StudentPet $pet, int $level): void
    {
        $eligible = collect(config('capybara-world.appearance_unlocks', []))
            ->filter(fn (array $unlock): bool => $level >= $unlock['level'])
            ->values();
        $eligibleKeys = $eligible->pluck('key')->all();

        foreach ($eligible as $unlock) {
            CapybaraAppearanceUnlock::query()->firstOrCreate(
                ['student_pet_id' => $pet->id, 'unlock_key' => $unlock['key']],
                ['level_required' => $unlock['level']],
            );
        }

        $query = $pet->appearanceUnlocks();
        if ($eligibleKeys === []) {
            $query->delete();
        } else {
            $query->whereNotIn('unlock_key', $eligibleKeys)->delete();
        }
    }
}
