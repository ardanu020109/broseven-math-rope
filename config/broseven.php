<?php

return [

    'super_admin' => [
        'name' => env('SUPER_ADMIN_NAME', 'Super Admin'),
        'email' => env('SUPER_ADMIN_EMAIL'),
        'password' => env('SUPER_ADMIN_PASSWORD'),
    ],

    'game' => [
        'room_code_length' => 6,
        'default_level' => 10,
        'min_level' => 5,
        'max_level' => 100,
        'level_presets' => [10, 20, 50, 100],
        'win_position' => 10,
        'question_time_limit' => 15,

        'countdown_seconds' => 3,
        'question_gap_ms' => 1500,
        'base_pull' => 1,
        'bonus_pull' => 1,
        'fast_answer_ms' => 3000,
        'wrong_penalty' => 1,
    ],

];