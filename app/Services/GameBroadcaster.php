<?php

namespace App\Services;

use App\Events\AnswerResult;
use App\Events\AnswerSubmitted;
use App\Events\GameCountdownStarted;
use App\Events\GameFinished;
use App\Events\GameStarted;
use App\Events\PlayerDisconnected;
use App\Events\PlayerJoinedRoom;
use App\Events\PlayerReady;
use App\Events\PlayerReconnected;
use App\Events\QuestionGenerated;
use App\Events\RoomUpdated;
use App\Events\RopePositionUpdated;
use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\GameQuestion;
use App\Models\GameRoom;
use App\Models\GameRoomPlayer;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

class GameBroadcaster
{
    /**
     * Dikirim setelah transaksi commit. Kegagalan broadcast tidak boleh menggagalkan request.
     *
     * @param  array<string, mixed>  $data
     */
    public function send(string $event, string $roomCode, array $data = []): void
    {
        DB::afterCommit(function () use ($event, $roomCode, $data) {
            try {
                event(new $event($roomCode, $data));
            } catch (Throwable $e) {
                report($e);
            }
        });
    }

    public function playerJoined(GameRoom $room, GameRoomPlayer $player): void
    {
        $player->loadMissing('user');

        $this->send(PlayerJoinedRoom::class, $room->code, [
            'player' => [
                'user_id' => $player->user_id,
                'name' => $player->user->name,
                'username' => $player->user->username,
                'avatar_url' => $player->user->avatar_path
                    ? Storage::disk('public')->url($player->user->avatar_path)
                    : null,
                'side' => $player->side->value,
            ],
            'room_status' => $room->status->value,
        ]);
    }

    public function ready(GameRoom $room, int $userId, bool $ready): void
    {
        $this->send(PlayerReady::class, $room->code, [
            'user_id' => $userId,
            'is_ready' => $ready,
            'room_status' => $room->status->value,
        ]);
    }

    public function roomUpdated(GameRoom $room, string $reason): void
    {
        $this->send(RoomUpdated::class, $room->code, [
            'reason' => $reason,
            'room_status' => $room->status->value,
        ]);
    }

    public function countdownStarted(GameRoom $room, GameMatch $match): void
    {
        $this->send(GameCountdownStarted::class, $room->code, [
            'countdown_ends_at_ms' => $this->ms($match->countdown_ends_at),
            'server_time_ms' => $this->ms(now()),
        ]);
    }

    public function gameStarted(GameMatch $match): void
    {
        $match->loadMissing('room');

        $this->send(GameStarted::class, $match->room->code, [
            'started_at_ms' => $this->ms($match->started_at),
            'question_mode' => $match->question_mode->value,
            'question_time_limit' => $match->question_time_limit,
        ]);
    }

    /** Hanya metadata waktu. Teks soal diambil klien lewat endpoint state miliknya sendiri. */
    public function questionGenerated(GameMatch $match, GameQuestion $question): void
    {
        $match->loadMissing('room');

        $this->send(QuestionGenerated::class, $match->room->code, [
            'owner_id' => $question->owner_id,
            'number' => $question->number,
            'issued_at_ms' => $this->ms($question->issued_at),
            'expires_at_ms' => $this->ms($question->expires_at),
        ]);
    }

    /**
     * @param  array{correct: bool, pull: int, question_closed: bool}  $result
     */
    public function answered(GameRoom $room, int $userId, int $questionId, array $result): void
    {
        $match = $room->matches()->latest('id')->first();
        $question = GameQuestion::query()->find($questionId);

        if (! $match || ! $question) {
            return;
        }

        $this->send(AnswerSubmitted::class, $room->code, [
            'user_id' => $userId,
            'question_number' => $question->number,
        ]);

        $this->send(AnswerResult::class, $room->code, [
            'user_id' => $userId,
            'question_number' => $question->number,
            'is_correct' => $result['correct'],
            'pull' => $result['pull'],
            'question_closed' => $result['question_closed'],
        ]);

        $this->send(RopePositionUpdated::class, $room->code, [
            'rope_position' => $match->rope_position,
            'win_position' => $match->win_position,
            'players' => $this->scoreboard($match),
        ]);
    }

    public function finished(GameMatch $match): void
    {
        $match->loadMissing('room');

        $this->send(GameFinished::class, $match->room->code, [
            'status' => $match->status->value,
            'winner_user_id' => $match->winner_id,
            'winner_side' => $match->winner_side?->value,
            'finish_reason' => match (true) {
                $match->status === MatchStatus::Finished => 'rope',
                $match->winner_id !== null => 'forfeit',
                default => 'cancelled',
            },
            'duration_seconds' => $match->duration_seconds,
            'rope_position' => $match->rope_position,
            'players' => $this->scoreboard($match),
        ]);
    }

    public function disconnected(GameRoom $room, int $userId): void
    {
        $this->send(PlayerDisconnected::class, $room->code, ['user_id' => $userId]);
    }

    public function reconnected(GameRoom $room, int $userId): void
    {
        $this->send(PlayerReconnected::class, $room->code, ['user_id' => $userId]);
    }

    /** @return array<int, array<string, mixed>> */
    private function scoreboard(GameMatch $match): array
    {
        return $match->players()->get()->map(fn ($p) => [
            'user_id' => $p->user_id,
            'side' => $p->side->value,
            'score' => $p->score,
            'correct_answers' => $p->correct_answers,
            'wrong_answers' => $p->wrong_answers,
        ])->all();
    }

    private function ms(?CarbonInterface $time): ?int
    {
        return $time ? (int) round($time->getPreciseTimestamp(3)) : null;
    }
}