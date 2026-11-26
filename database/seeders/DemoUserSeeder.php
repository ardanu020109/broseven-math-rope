<?php

namespace Database\Seeders;

use App\Models\User;
use App\Models\UserGameStatistic;
use Illuminate\Database\Seeder;

class DemoUserSeeder extends Seeder
{
    public function run(): void
    {
        $players = [
            ['Alpha Rope', 'alpha_rope', 'player1@broseven.test', 12, 4],
            ['Bravo Rope', 'bravo_rope', 'player2@broseven.test', 9, 6],
            ['Charlie Rope', 'charlie_rope', 'player3@broseven.test', 5, 5],
            ['Delta Rope', 'delta_rope', 'player4@broseven.test', 2, 8],
        ];

        foreach ($players as [$name, $username, $email, $wins, $losses]) {
            $user = User::firstOrNew(['email' => $email]);

            if (! $user->exists) {
                $user->forceFill([
                    'name' => $name,
                    'username' => $username,
                    'password' => 'password',
                    'email_verified_at' => now(),
                ]);
            }

            $user->forceFill(['is_active' => true])->save();

            $total = $wins + $losses;

            UserGameStatistic::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'total_matches' => $total,
                    'wins' => $wins,
                    'losses' => $losses,
                    'win_rate' => $total > 0 ? round($wins / $total * 100, 2) : 0,
                    'correct_answers' => $wins * 14,
                    'wrong_answers' => $losses * 5,
                    'best_win_streak' => min($wins, 5),
                    'last_settings' => [
                        'level' => 10,
                        'operations' => ['multiplication', 'addition'],
                    ],
                    'last_played_at' => now()->subDays(random_int(0, 6)),
                ]
            );
        }

        $this->command?->info('4 akun dummy dibuat (player1..4@broseven.test, password: password).');
    }
}