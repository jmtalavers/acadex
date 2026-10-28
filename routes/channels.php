<?php

use App\Models\Student;
use App\Models\StudentPet;
use App\Services\CapybaraProgressionService;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('capybara-world', function ($user): array|false {
    if (! $user->is_active || ! $user->can('student-portal.view')) {
        return false;
    }

    $student = Student::query()
        ->where('user_id', $user->id)
        ->where('status', 'active')
        ->first();
    $pet = $student
        ? StudentPet::query()->with('appearanceUnlocks')->where('student_id', $student->id)->first()
        : null;

    if (! $student || ! $pet) {
        return false;
    }

    if (! $pet->is_visible) {
        return [
            'id' => 'hidden-'.hash_hmac('sha256', (string) $user->getAuthIdentifier(), (string) config('app.key')),
            'isVisible' => false,
        ];
    }

    return [
        'id' => (string) $pet->id,
        'petId' => (int) $pet->id,
        'isVisible' => true,
        'name' => $pet->show_display_name ? $user->name : 'Capybara',
        'characterStyle' => $student->gender === 'female' ? 'female' : ($student->gender === 'male' ? 'male' : 'neutral'),
        'level' => (int) $pet->level,
        'appearance' => CapybaraProgressionService::stageForLevel((int) $pet->level),
        'unlocks' => $pet->appearanceUnlocks->pluck('unlock_key')->all(),
    ];
});
