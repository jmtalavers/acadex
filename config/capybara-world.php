<?php

return [
    'activities' => [
        'participation' => ['label' => 'Class participation', 'xp' => 10],
        'recitation' => ['label' => 'Recitation', 'xp' => 15],
        'assignment' => ['label' => 'Assignment completion', 'xp' => 20],
        'teamwork' => ['label' => 'Teamwork', 'xp' => 15],
        'classroom_activity' => ['label' => 'Classroom activity', 'xp' => 20],
        'leadership' => ['label' => 'Leadership', 'xp' => 25],
    ],
    'teacher_limits' => [
        'daily_total_xp' => 500,
        'daily_per_student_xp' => 50,
        'max_students_per_award' => 50,
    ],
    'stages' => [
        ['key' => 'baby', 'name' => 'Baby Capybara', 'min' => 1, 'max' => 5],
        ['key' => 'baby_accessories', 'name' => 'Blue Bandana', 'min' => 6, 'max' => 10],
        ['key' => 'young', 'name' => 'Young Capybara', 'min' => 11, 'max' => 20],
        ['key' => 'explorer', 'name' => 'Explorer Capybara', 'min' => 21, 'max' => 30],
        ['key' => 'adult', 'name' => 'Scholar Capybara', 'min' => 31, 'max' => 49],
        ['key' => 'legendary', 'name' => 'Legendary Capybara', 'min' => 50, 'max' => null],
    ],
    'appearance_unlocks' => [
        ['key' => 'cozy_scarf', 'label' => 'Cozy scarf', 'level' => 6],
        ['key' => 'leaf_crown', 'label' => 'Leaf crown', 'level' => 8],
        ['key' => 'explorer_hat', 'label' => 'Explorer hat', 'level' => 21],
        ['key' => 'trail_backpack', 'label' => 'Trail backpack', 'level' => 25],
        ['key' => 'warm_glow', 'label' => 'Warm glow', 'level' => 31],
        ['key' => 'legendary_cape', 'label' => 'Legendary cape', 'level' => 50],
        ['key' => 'star_trail', 'label' => 'Star trail', 'level' => 50],
    ],
];
