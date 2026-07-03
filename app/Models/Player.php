<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlayerRole;
use App\Enums\PlayerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Player extends Model
{
    protected $fillable = ['team_id', 'name', 'game_uid', 'role', 'country', 'status'];

    protected function casts(): array
    {
        return [
            'role'   => PlayerRole::class,
            'status' => PlayerStatus::class,
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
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
