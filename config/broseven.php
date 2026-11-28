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
        'min_time' => 5,
        'max_time' => 60,
        'time_presets' => [10, 15, 20, 30],
        'default_question_mode' => 'same',

        'countdown_seconds' => 3,
        'question_gap_ms' => 1500,
        'base_pull' => 1,
        'bonus_pull' => 1,
        'fast_answer_ms' => 3000,
        'wrong_penalty' => 1,
    ],

    'leaderboard' => [
        'min_matches_for_rate' => 5,
        'max_entries' => 50,
    ],

    'security' => [
        'csp' => env('SECURITY_CSP', env('APP_ENV') === 'production' ? 'report' : 'off'),
        'hsts' => (bool) env('SECURITY_HSTS', env('APP_ENV') === 'production'),
        'trusted_proxies' => env('TRUSTED_PROXIES'),
    ],

    'presence' => [
        'heartbeat_seconds' => 4,
        'disconnect_after' => 10,
        'forfeit_after' => 30,
        'idle_room_after' => 60,
    ],

];