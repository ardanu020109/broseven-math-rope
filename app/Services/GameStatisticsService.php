<?php

namespace App\Services;

use App\Enums\MathOperation;
use App\Enums\MatchStatus;
use Illuminate\Support\Facades\DB;

class GameStatisticsService
{
    public function __construct(private readonly LeaderboardService $leaderboard)
    {
    }

    /**
     * Statistik pertandingan keseluruhan untuk Super Admin.
     *
     * @return array<string, mixed>
     */
    public function overview(int $days): array
    {
        $days = in_array($days, [7, 14, 30], true) ? $days : 14;

        $finished = MatchStatus::Finished->value;
        $abandoned = MatchStatus::Abandoned->value;
        $matches = fn () => DB::table('game_matches');

        $answersTotal = DB::table('game_answers')->count();
        $answersCorrect = DB::table('game_answers')->where('is_correct', true)->count();
        $avgResponse = DB::table('game_answers')->where('is_correct', true)->avg('response_time_ms');
        $avgDuration = $matches()->where('status', $finished)->avg('duration_seconds');
        $avgQuestions = $matches()->where('status', $finished)->avg('question_count');

        return [
            'days' => $days,
            'matches' => [
                'total' => $matches()->count(),
                'finished' => $matches()->where('status', $finished)->count(),
                'forfeited' => $matches()->where('status', $abandoned)->whereNotNull('winner_id')->count(),
                'cancelled' => $matches()->where('status', $abandoned)->whereNull('winner_id')->count(),
                'in_progress' => $matches()->whereIn('status', [MatchStatus::Countdown->value, MatchStatus::Playing->value])->count(),
                'avg_duration_seconds' => $avgDuration !== null ? (int) round($avgDuration) : null,
                'avg_questions' => $avgQuestions !== null ? round((float) $avgQuestions, 1) : null,
            ],
            'answers' => [
                'total' => $answersTotal,
                'correct' => $answersCorrect,
                'accuracy' => $answersTotal > 0 ? round($answersCorrect / $answersTotal * 100, 1) : null,
                'avg_response_ms' => $avgResponse !== null ? (int) round($avgResponse) : null,
            ],
            'by_operation' => $this->byOperation(),
            'by_mode' => [
                'same' => $matches()->where('question_mode', 'same')->count(),
                'different' => $matches()->where('question_mode', 'different')->count(),
            ],
            'activity' => $this->activity($days),
            'top_players' => $this->leaderboard->board('wins', 5)['entries'],
        ];
    }

    /** @return array<int, array<string, mixed>> */
    private function byOperation(): array
    {
        $questions = DB::table('game_questions')
            ->select('operation', DB::raw('COUNT(*) as total'))
            ->groupBy('operation')
            ->pluck('total', 'operation');

        $answers = DB::table('game_answers')
            ->join('game_questions', 'game_questions.id', '=', 'game_answers.game_question_id')
            ->select(
                'game_questions.operation as operation',
                DB::raw('COUNT(*) as total'),
                DB::raw('SUM(game_answers.is_correct) as correct')
            )
            ->groupBy('game_questions.operation')
            ->get()
            ->keyBy('operation');

        return array_map(function (MathOperation $operation) use ($questions, $answers) {
            $row = $answers->get($operation->value);
            $total = (int) ($row->total ?? 0);
            $correct = (int) ($row->correct ?? 0);

            return [
                'operation' => $operation->value,
                'label' => $operation->label(),
                'questions' => (int) ($questions[$operation->value] ?? 0),
                'answers' => $total,
                'correct' => $correct,
                'accuracy' => $total > 0 ? round($correct / $total * 100, 1) : null,
            ];
        }, MathOperation::cases());
    }

    /** @return array<int, array<string, mixed>> */
    private function activity(int $days): array
    {
        $from = now()->subDays($days - 1)->startOfDay();

        $rows = DB::table('game_matches')
            ->where('created_at', '>=', $from)
            ->selectRaw(
                'DATE(created_at) as day, COUNT(*) as total, SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as finished',
                [MatchStatus::Finished->value]
            )
            ->groupBy('day')
            ->get()
            ->keyBy('day');

        $activity = [];

        for ($i = $days - 1; $i >= 0; $i--) {
            $date = now()->subDays($i)->startOfDay();
            $row = $rows->get($date->toDateString());

            $activity[] = [
                'date' => $date->toDateString(),
                'label' => $date->format('d/m'),
                'matches' => (int) ($row->total ?? 0),
                'finished' => (int) ($row->finished ?? 0),
            ];
        }

        return $activity;
    }
}