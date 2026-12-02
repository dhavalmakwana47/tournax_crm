<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class Player extends Model
{
    protected $fillable = ['team_id', 'user_id', 'added_by', 'name', 'game_uid', 'role', 'country', 'status', 'claim_token', 'claimed_at'];

    protected static function booted(): void
    {
        static::creating(function (Player $player): void {
            if ($player->user_id === null && empty($player->claim_token)) {
                $player->claim_token = 'TXC-'.Str::upper(Str::random(10));
            }
        });
    }

    protected function casts(): array
    {
        return [
            'role'       => PlayerRole::class,
            'status'     => PlayerStatus::class,
            'claimed_at' => 'datetime',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function addedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'added_by');
    }

    public function isRegistered(): bool
    {
        return $this->user_id !== null;
    }

    public function isClaimed(): bool
    {
        return $this->claimed_at !== null;
    }

    public function matchResults(): HasMany
    {
        return $this->hasMany(PlayerResult::class);
    }

    public function statistics(): HasMany
    {
        return $this->hasMany(PlayerStatistic::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }
}
