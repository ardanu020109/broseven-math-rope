<?php

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\PlayerSide;
use App\Enums\QuestionMode;
use App\Enums\RoomStatus;
use App\Exceptions\GameRuleException;
use App\Models\GameAnswer;
use App\Models\GameMatch;
use App\Models\GameRoom;
use App\Models\User;
use App\Models\UserGameStatistic;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class GameMatchService
{
    public function __construct(
        private readonly GameQuestionService $questions,
        private readonly GameScoringService $scoring,
        private readonly GameResultService $results,
    ) {
    }

    public function start(User $user, GameRoom $room): GameMatch
    {
        return DB::transaction(function () use ($user, $room) {
            $room = GameRoom::query()->whereKey($room->getKey())->lockForUpdate()->firstOrFail();

            if ($room->host_id !== $user->id) {
                throw new GameRuleException('Hanya pembuat room yang dapat memulai pertandingan.', 403, 'only_host');
            }

            $players = $room->players()->get();

            if (
                $room->status !== RoomStatus::Ready
                || $players->count() !== GameRoom::MAX_PLAYERS
                || $players->contains(fn ($player) => ! $player->is_ready)
            ) {
                throw new GameRuleException('Kedua pemain harus siap sebelum pertandingan dimulai.', 409, 'room_not_ready');
            }

            $match = $room->matches()->create([
                'status' => MatchStatus::Countdown,
                'level' => $room->level,
                'operations' => $room->operations,
                'win_position' => $room->win_position,
                'question_time_limit' => $room->question_time_limit,
                'question_mode' => $room->question_mode,
                'wrong_answer_penalty' => $room->wrong_answer_penalty,
                'rope_position' => 0,
                'countdown_ends_at' => now()->startOfSecond()
                    ->addSeconds((int) config('broseven.game.countdown_seconds', 3) + 1),
            ]);

            foreach ($players as $player) {
                $match->players()->create(['user_id' => $player->user_id, 'side' => $player->side]);

                UserGameStatistic::updateOrCreate(
                    ['user_id' => $player->user_id],
                    ['last_settings' => [
                        'level' => $room->level,
                        'operations' => $room->operations,
                        'wrong_answer_penalty' => $room->wrong_answer_penalty,
                        'question_mode' => $room->question_mode->value,
                        'question_time_limit' => $room->question_time_limit,
                    ]]
                );
            }

            $room->update(['status' => RoomStatus::Playing, 'started_at' => now()]);

            app(GameBroadcaster::class)->countdownStarted($room, $match);

            return $match;
        });
    }

    /**
     * State pertandingan untuk satu pemain. Memajukan countdown/soal bila waktunya sudah lewat.
     *
     * @return array<string, mixed>
     */
    public function state(User $viewer, GameRoom $room): array
    {
        $match = $this->latestMatch($room);

        if ($this->needsAdvance($match)) {
            DB::transaction(fn () => $this->advanceLocked($match->getKey()));
        }

        return $this->buildState($viewer, $room, $this->latestMatch($room));
    }

    /**
     * @return array{state: array<string, mixed>, result: array<string, mixed>}
     */
    public function submitAnswer(User $user, GameRoom $room, int $questionId, int $answer): array
    {
        $match = $this->latestMatch($room);

        $result = DB::transaction(function () use ($user, $match, $questionId, $answer) {
            $match = $this->advanceLocked($match->getKey());
            $now = now();

            if ($match->status !== MatchStatus::Playing) {
                throw new GameRuleException('Pertandingan tidak sedang berlangsung.', 409, 'match_not_playing');
            }

            $player = $match->players()->where('user_id', $user->id)->first();

            if (! $player) {
                throw new GameRuleException('Anda bukan pemain di pertandingan ini.', 403, 'not_in_match');
            }

            // Mode berbeda: hanya soal milik pemain ini yang boleh dijawab olehnya.
            $ownerId = $this->questions->ownerKey($match, $user->id);
            $question = $this->questions->current($match, $ownerId);

            if (! $question || $question->id !== $questionId || $question->closed_at !== null) {
                throw new GameRuleException('Soal ini sudah ditutup. Lihat soal berikutnya.', 409, 'question_closed');
            }

            if ($now->lt($question->issued_at)) {
                throw new GameRuleException('Soal belum dimulai.', 409, 'question_not_started');
            }

            if ($question->answers()->where('user_id', $user->id)->exists()) {
                throw new GameRuleException('Kamu sudah menjawab soal ini.', 409, 'already_answered');
            }

            $correct = $answer === $question->correct_answer;
            $responseMs = max(0, (int) $question->issued_at->diffInMilliseconds($now));
            $pull = $correct
                ? $this->scoring->pullFor($responseMs, $match->question_time_limit)
                : ($match->wrong_answer_penalty ? -$this->scoring->penalty() : 0);

            GameAnswer::create([
                'game_question_id' => $question->id,
                'game_match_id' => $match->id,
                'user_id' => $user->id,
                'answer' => $answer,
                'is_correct' => $correct,
                'response_time_ms' => $responseMs,
                'pull_amount' => $pull,
                'submitted_at' => $now,
            ]);

            $player->update([
                'score' => $player->score + max($pull, 0),
                'correct_answers' => $player->correct_answers + ($correct ? 1 : 0),
                'wrong_answers' => $player->wrong_answers + ($correct ? 0 : 1),
                'total_response_ms' => $player->total_response_ms + ($correct ? $responseMs : 0),
            ]);

            $rope = $this->scoring->move($match->rope_position, $player->side, $pull, $match->win_position);
            $match->update(['rope_position' => $rope]);
            $winnerSide = $this->scoring->winnerSide($rope, $match->win_position);
            $different = $match->question_mode === QuestionMode::Different;

            if ($winnerSide) {
                $this->questions->close($question, $correct ? $user->id : null, $now);
                $this->results->finish($match, $winnerSide, MatchStatus::Finished);
            } elseif ($correct) {
                $this->questions->close($question, $user->id, $now);
                $this->questions->issue($match, $this->nextIssueTime($now), $ownerId);
            } elseif ($different) {
                // Mode berbeda: soal pribadi langsung diganti setelah jawaban salah.
                $this->questions->close($question, null, $now);
                $this->questions->issue($match, $this->nextIssueTime($now), $ownerId);
            } elseif ($question->answers()->count() >= GameRoom::MAX_PLAYERS) {
                $this->questions->close($question, null, $now);
                $this->questions->issue($match, $this->nextIssueTime($now), $ownerId);
            }

            return [
                'correct' => $correct,
                'pull' => $pull,
                'question_closed' => $question->refresh()->closed_at !== null,
            ];
        });

        return [
            'state' => $this->buildState($user, $room, $this->latestMatch($room)),
            'result' => $result,
        ];
    }

    /**
     * Pemain keluar saat room berstatus playing. Dipanggil dari GameRoomService::leave
     * (room sudah terkunci di dalam transaksi).
     */
    public function forfeit(User $user, GameRoom $room): void
    {
        $match = $room->matches()->latest('id')->first();

        if (! $match) {
            return;
        }

        $match = GameMatch::query()->whereKey($match->getKey())->lockForUpdate()->firstOrFail();

        if ($match->isFinished()) {
            return;
        }

        $leaver = $match->players()->where('user_id', $user->id)->firstOrFail();
        $leaver->update(['left_early' => true]);

        if ($match->status === MatchStatus::Countdown) {
            $this->results->finish($match, null, MatchStatus::Abandoned, false);

            return;
        }

        $this->results->finish($match, $leaver->side->opposite(), MatchStatus::Abandoned);
    }

    private function latestMatch(GameRoom $room): GameMatch
    {
        $match = $room->matches()->latest('id')->first();

        if (! $match) {
            throw new GameRuleException('Pertandingan belum dimulai.', 404, 'no_match');
        }

        return $match;
    }

    private function nextIssueTime(CarbonInterface $now): CarbonInterface
    {
        return $now->copy()->addMilliseconds((int) config('broseven.game.question_gap_ms', 1500));
    }

    /** @return array<int, int> */
    private function ownerIds(GameMatch $match): array
    {
        return $match->question_mode === QuestionMode::Different
            ? $match->players()->orderBy('id')->pluck('user_id')->all()
            : [0];
    }

    private function needsAdvance(GameMatch $match): bool
    {
        $now = now();

        if ($match->status === MatchStatus::Countdown) {
            return $now->gte($match->countdown_ends_at);
        }

        if ($match->status !== MatchStatus::Playing) {
            return false;
        }

        foreach ($this->ownerIds($match) as $ownerId) {
            $question = $this->questions->current($match, $ownerId);

            if (! $question || ($question->closed_at === null && $now->gte($question->expires_at))) {
                return true;
            }
        }

        return false;
    }

    private function advanceLocked(int $matchId): GameMatch
    {
        $match = GameMatch::query()->whereKey($matchId)->lockForUpdate()->firstOrFail();
        $now = now();

        if ($match->status === MatchStatus::Countdown && $now->gte($match->countdown_ends_at)) {
            $match->update(['status' => MatchStatus::Playing, 'started_at' => $match->countdown_ends_at]);

            app(GameBroadcaster::class)->gameStarted($match);

            foreach ($this->ownerIds($match) as $ownerId) {
                $this->questions->issue($match, $match->countdown_ends_at, $ownerId);
            }

            return $match;
        }

        if ($match->status === MatchStatus::Playing) {
            foreach ($this->ownerIds($match) as $ownerId) {
                $question = $this->questions->current($match, $ownerId);

                if (! $question) {
                    $this->questions->issue($match, $now, $ownerId);
                } elseif ($question->closed_at === null && $now->gte($question->expires_at)) {
                    $this->questions->close($question, null, $question->expires_at);
                    $this->questions->issue($match, $this->nextIssueTime($now), $ownerId);
                }
            }
        }

        return $match;
    }

    private function ms(?CarbonInterface $time): ?int
    {
        return $time ? (int) round($time->getPreciseTimestamp(3)) : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function buildState(User $viewer, GameRoom $room, GameMatch $match): array
    {
        $match->load('players.user');
        $now = now();
        $mine = $match->players->firstWhere('user_id', $viewer->id);
        $different = $match->question_mode === QuestionMode::Different;
        $ownerId = $this->questions->ownerKey($match, $viewer->id);
        $question = $this->questions->current($match, $ownerId);

        $questionPayload = null;

        if ($question && $question->closed_at === null && $match->status === MatchStatus::Playing) {
            $answers = $question->answers()->get(['user_id', 'is_correct']);
            $myAnswer = $answers->firstWhere('user_id', $viewer->id);
            $started = $now->gte($question->issued_at);

            $questionPayload = [
                'id' => $question->id,
                'number' => $question->number,
                'text' => $started ? $question->displayText() : null,
                'started' => $started,
                'issued_at_ms' => $this->ms($question->issued_at),
                'expires_at_ms' => $this->ms($question->expires_at),
                'my_answered' => $myAnswer !== null,
                'my_correct' => $myAnswer?->is_correct,
                'opponent_answered' => ! $different && $answers->contains(fn ($a) => $a->user_id !== $viewer->id),
            ];
        }

        // Jawaban benar hanya dibuka untuk soal yang SUDAH ditutup (milik pemain sendiri pada mode berbeda).
        $last = $match->questions()
            ->where('owner_id', $ownerId)
            ->whereNotNull('closed_at')
            ->orderByDesc('number')
            ->first();
        $winner = $match->winner_id ? $match->players->firstWhere('user_id', $match->winner_id) : null;

        return [
            'room_code' => $room->code,
            'status' => $match->status->value,
            'server_time_ms' => $this->ms($now),
            'countdown_ends_at_ms' => $this->ms($match->countdown_ends_at),
            'settings' => [
                'level' => $match->level,
                'operations' => $match->operations,
                'question_time_limit' => $match->question_time_limit,
                'question_mode' => $match->question_mode->value,
                'wrong_answer_penalty' => $match->wrong_answer_penalty,
            ],
            'rope_position' => $match->rope_position,
            'win_position' => $match->win_position,
            'my_side' => $mine?->side->value,
            'players' => $match->players
                ->sortBy(fn ($p) => $p->side === PlayerSide::Left ? 0 : 1)
                ->values()
                ->map(fn ($p) => [
                    'user_id' => $p->user_id,
                    'name' => $p->user->name,
                    'username' => $p->user->username,
                    'avatar_url' => $p->user->avatar_path
                        ? Storage::disk('public')->url($p->user->avatar_path)
                        : null,
                    'side' => $p->side->value,
                    'score' => $p->score,
                    'correct_answers' => $p->correct_answers,
                    'wrong_answers' => $p->wrong_answers,
                    'is_me' => $p->user_id === $viewer->id,
                    'is_winner' => (bool) $p->is_winner,
                    'left_early' => (bool) $p->left_early,
                ])->all(),
            'question' => $questionPayload,
            'last_result' => $last ? [
                'number' => $last->number,
                'text' => $last->displayText(),
                'correct_answer' => $last->correct_answer,
                'winner_user_id' => $last->answered_by,
            ] : null,
            'winner' => $winner ? [
                'user_id' => $winner->user_id,
                'name' => $winner->user->name,
                'side' => $winner->side->value,
            ] : null,
            'finish_reason' => match (true) {
                $match->status === MatchStatus::Finished => 'rope',
                $match->status === MatchStatus::Abandoned && $match->winner_id !== null => 'forfeit',
                $match->status === MatchStatus::Abandoned => 'cancelled',
                default => null,
            },
            'duration_seconds' => $match->duration_seconds,
        ];
    }
}