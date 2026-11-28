<?php

namespace App\Console\Commands;

use App\Enums\MatchStatus;
use App\Enums\RoomStatus;
use App\Models\GameRoom;
use App\Services\GameResultService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CleanupStaleRooms extends Command
{
    protected $signature = 'broseven:cleanup-rooms {--minutes=30 : Batas tanpa aktivitas semua pemain (menit)}';

    protected $description = 'Menutup room aktif yang ditinggalkan semua pemainnya.';

    public function handle(GameResultService $results): int
    {
        $cutoff = now()->subMinutes(max(5, (int) $this->option('minutes')));
        $closed = 0;

        foreach (GameRoom::query()->active()->pluck('id') as $id) {
            DB::transaction(function () use ($id, $cutoff, $results, &$closed) {
                $room = GameRoom::query()->whereKey($id)->lockForUpdate()->first();

                if (! $room || ! $room->status->isActive()) {
                    return;
                }

                $lastSeen = $room->players()->get()
                    ->map(fn ($p) => $p->last_seen_at ?? $p->joined_at ?? $p->created_at)
                    ->max() ?? $room->created_at;

                if ($lastSeen->gt($cutoff)) {
                    return;
                }

                if ($room->status === RoomStatus::Playing) {
                    $match = $room->matches()->latest('id')->lockForUpdate()->first();

                    if ($match && ! $match->isFinished()) {
                        // Dibatalkan tanpa pemenang dan tanpa mengubah statistik pemain.
                        $results->finish($match, null, MatchStatus::Abandoned, false);
                    } else {
                        $room->update(['status' => RoomStatus::Finished, 'finished_at' => now()]);
                    }
                } else {
                    $room->update(['status' => RoomStatus::Cancelled, 'cancelled_at' => now()]);
                }

                $closed++;
            });
        }

        $this->info("{$closed} room ditutup.");

        return self::SUCCESS;
    }
}