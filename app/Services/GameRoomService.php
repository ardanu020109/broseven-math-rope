<?php

namespace App\Services;

use App\Enums\MathOperation;
use App\Enums\PlayerSide;
use App\Enums\RoomStatus;
use App\Exceptions\GameRuleException;
use App\Models\GameRoom;
use App\Models\User;
use App\Models\UserGameStatistic;
use Illuminate\Support\Facades\DB;

class GameRoomService
{
    public function activeRoomFor(User $user): ?GameRoom
    {
        return GameRoom::query()
            ->active()
            ->whereHas('players', fn ($players) => $players->where('user_id', $user->id))
            ->latest('id')
            ->first();
    }

    public function find(string $code): GameRoom
    {
        $room = GameRoom::query()
            ->with(['players.user', 'host'])
            ->where('code', strtoupper($code))
            ->first();

        if (! $room) {
            throw new GameRuleException('Room tidak ditemukan. Periksa kembali kodenya.', 404, 'room_not_found');
        }

        return $room;
    }

    /**
     * @param  array{level: int, operations: array<int, string>, wrong_answer_penalty?: bool, question_mode?: string, question_time_limit?: int}  $settings
     */
    public function create(User $user, array $settings): GameRoom
    {
        return DB::transaction(function () use ($user, $settings) {
            $this->lockUser($user);
            $this->assertNoActiveRoom($user);

            $operations = $this->normalizeOperations($settings['operations']);
            $penalty = (bool) ($settings['wrong_answer_penalty'] ?? false);
            $mode = (string) ($settings['question_mode'] ?? config('broseven.game.default_question_mode', 'same'));
            $timeLimit = (int) ($settings['question_time_limit'] ?? config('broseven.game.question_time_limit', 15));

            $room = GameRoom::create([
                'code' => GameRoom::generateCode(),
                'host_id' => $user->id,
                'status' => RoomStatus::Waiting,
                'level' => (int) $settings['level'],
                'operations' => $operations,
                'win_position' => (int) config('broseven.game.win_position', 10),
                'question_time_limit' => $timeLimit,
                'question_mode' => $mode,
                'wrong_answer_penalty' => $penalty,
            ]);

            $room->players()->create([
                'user_id' => $user->id,
                'side' => PlayerSide::Left,
                'joined_at' => now(),
                'last_seen_at' => now(),
            ]);

            UserGameStatistic::updateOrCreate(
                ['user_id' => $user->id],
                ['last_settings' => [
                    'level' => (int) $settings['level'],
                    'operations' => $operations,
                    'wrong_answer_penalty' => $penalty,
                    'question_mode' => $mode,
                    'question_time_limit' => $timeLimit,
                ]]
            );

            return $room;
        });
    }

    public function join(User $user, string $code): GameRoom
    {
        return DB::transaction(function () use ($user, $code) {
            $room = GameRoom::query()->where('code', strtoupper($code))->lockForUpdate()->first();

            if (! $room) {
                throw new GameRuleException('Room tidak ditemukan. Periksa kembali kodenya.', 404, 'room_not_found');
            }

            $this->lockUser($user);

            $alreadyIn = $room->players()->where('user_id', $user->id)->exists();

            if ($alreadyIn && $room->status->isActive()) {
                return $room;
            }

            $this->assertNoActiveRoom($user);

            if (! $room->status->isOpen()) {
                throw new GameRuleException('Room ini sudah tidak menerima pemain.', 409, 'room_closed');
            }

            if ($room->players()->count() >= GameRoom::MAX_PLAYERS) {
                throw new GameRuleException('Room ini sudah penuh.', 409, 'room_full');
            }

            $leftTaken = $room->players()->where('side', PlayerSide::Left->value)->exists();

            $room->players()->create([
                'user_id' => $user->id,
                'side' => $leftTaken ? PlayerSide::Right : PlayerSide::Left,
                'joined_at' => now(),
                'last_seen_at' => now(),
            ]);

            $room->players()->update(['is_ready' => false]);
            $room->update(['status' => RoomStatus::Waiting]);

            return $room;
        });
    }

    public function setReady(User $user, GameRoom $room, bool $ready): GameRoom
    {
        return DB::transaction(function () use ($user, $room, $ready) {
            $room = $this->lockRoom($room);

            if (! $room->status->isOpen()) {
                throw new GameRuleException('Room tidak lagi dalam tahap persiapan.', 409, 'room_not_open');
            }

            $player = $room->players()->where('user_id', $user->id)->firstOrFail();

            if ($ready && $room->players()->count() < GameRoom::MAX_PLAYERS) {
                throw new GameRuleException('Tunggu lawan masuk sebelum menekan Ready.', 409, 'waiting_opponent');
            }

            $player->update(['is_ready' => $ready]);

            $allReady = $room->players()->count() === GameRoom::MAX_PLAYERS
                && $room->players()->where('is_ready', false)->doesntExist();

            $room->update(['status' => $allReady ? RoomStatus::Ready : RoomStatus::Waiting]);

            return $room;
        });
    }

    /**
     * Saat bermain: dianggap menyerah. Pemain kedua keluar: room dibuka kembali.
     * Pembuat room keluar: room dibatalkan.
     */
    public function leave(User $user, GameRoom $room): void
    {
        DB::transaction(function () use ($user, $room) {
            $room = $this->lockRoom($room);

            if ($room->status === RoomStatus::Playing) {
                app(GameMatchService::class)->forfeit($user, $room);

                return;
            }

            if ($room->host_id === $user->id) {
                $this->cancelLocked($room);

                return;
            }

            if (! $room->status->isOpen()) {
                return;
            }

            $room->players()->where('user_id', $user->id)->delete();
            $room->players()->update(['is_ready' => false]);
            $room->update(['status' => RoomStatus::Waiting]);
        });
    }

    public function cancel(User $user, GameRoom $room): void
    {
        DB::transaction(fn () => $this->cancelLocked($this->lockRoom($room)));
    }

    private function cancelLocked(GameRoom $room): void
    {
        if ($room->status === RoomStatus::Playing) {
            throw new GameRuleException('Pertandingan sedang berlangsung dan tidak dapat dibatalkan.', 409, 'match_in_progress');
        }

        if (! $room->status->isOpen()) {
            return;
        }

        $room->update(['status' => RoomStatus::Cancelled, 'cancelled_at' => now()]);
    }

    private function lockRoom(GameRoom $room): GameRoom
    {
        return GameRoom::query()->whereKey($room->getKey())->lockForUpdate()->firstOrFail();
    }

    private function lockUser(User $user): void
    {
        User::query()->whereKey($user->getKey())->lockForUpdate()->first();
    }

    private function assertNoActiveRoom(User $user): void
    {
        $existing = $this->activeRoomFor($user);

        if ($existing) {
            throw new GameRuleException(
                'Kamu masih berada di room lain. Keluar dulu sebelum membuat atau bergabung ke room baru.',
                409,
                'already_in_room',
                ['room_code' => $existing->code]
            );
        }
    }

    /**
     * @param  array<int, string>  $operations
     * @return array<int, string>
     */
    private function normalizeOperations(array $operations): array
    {
        return array_values(array_filter(
            MathOperation::values(),
            fn (string $value) => in_array($value, $operations, true)
        ));
    }
}