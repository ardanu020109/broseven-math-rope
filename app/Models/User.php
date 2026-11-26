<?php

namespace App\Models;

use App\Enums\UserRole;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * role, is_active, dan deactivated_at sengaja TIDAK mass-assignable.
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'avatar_path',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $attributes = [
        'role' => 'user',
        'is_active' => true,
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
            'last_login_at' => 'datetime',
            'deactivated_at' => 'datetime',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SuperAdmin;
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    public function scopeInactive(Builder $query): Builder
    {
        return $query->where('is_active', false);
    }

    public function scopePlayers(Builder $query): Builder
    {
        return $query->where('role', UserRole::User->value);
    }

    public function gameRooms(): HasMany
    {
        return $this->hasMany(GameRoom::class, 'host_id');
    }

    public function roomPlayers(): HasMany
    {
        return $this->hasMany(GameRoomPlayer::class);
    }

    public function matchPlayers(): HasMany
    {
        return $this->hasMany(GameMatchPlayer::class);
    }

    public function gameStatistic(): HasOne
    {
        return $this->hasOne(UserGameStatistic::class);
    }
}