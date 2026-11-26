<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\Storage;

/** @mixin \App\Models\User */
class AdminUserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'username' => $this->username,
            'email' => $this->email,
            'role' => $this->role->value,
            'role_label' => $this->role->label(),
            'is_super_admin' => $this->isSuperAdmin(),
            'is_active' => $this->isActive(),
            'avatar_url' => $this->avatar_path
                ? Storage::disk('public')->url($this->avatar_path)
                : null,
            'last_login_at' => $this->last_login_at?->toISOString(),
            'deactivated_at' => $this->deactivated_at?->toISOString(),
            'created_at' => $this->created_at?->toISOString(),
            'statistics' => $this->whenLoaded('gameStatistic', fn () => $this->gameStatistic ? [
                'total_matches' => $this->gameStatistic->total_matches,
                'wins' => $this->gameStatistic->wins,
                'losses' => $this->gameStatistic->losses,
                'win_rate' => (float) $this->gameStatistic->win_rate,
                'last_played_at' => $this->gameStatistic->last_played_at?->toISOString(),
            ] : null),
        ];
    }
}