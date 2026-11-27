<?php

namespace App\Http\Resources;

use App\Enums\MatchStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\GameMatch */
class MatchHistoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $uid = $request->user()->id;
        $me = $this->players->firstWhere('user_id', $uid);
        $opponent = $this->players->first(fn ($p) => $p->user_id !== $uid);

        return [
            'id' => $this->id,
            'result' => $this->winner_id === $uid ? 'win' : 'loss',
            'finish_reason' => $this->status === MatchStatus::Finished ? 'rope' : 'forfeit',
            'opponent' => $opponent ? [
                'name' => $opponent->user->name,
                'username' => $opponent->user->username,
                'avatar_url' => $opponent->user->avatar_path
                    ? Storage::disk('public')->url($opponent->user->avatar_path)
                    : null,
            ] : null,
            'level' => $this->level,
            'operations' => $this->operations,
            'question_mode' => $this->question_mode->value,
            'question_time_limit' => $this->question_time_limit,
            'duration_seconds' => $this->duration_seconds,
            'me' => $this->stats($me),
            'opponent_stats' => $this->stats($opponent),
            'finished_at' => $this->finished_at?->toISOString(),
        ];
    }

    /** @return array<string, mixed> */
    private function stats($player): array
    {
        return [
            'score' => $player?->score ?? 0,
            'correct_answers' => $player?->correct_answers ?? 0,
            'wrong_answers' => $player?->wrong_answers ?? 0,
            'left_early' => (bool) ($player?->left_early ?? false),
            'avg_response_ms' => $player && $player->correct_answers > 0
                ? (int) round($player->total_response_ms / $player->correct_answers)
                : null,
        ];
    }
}