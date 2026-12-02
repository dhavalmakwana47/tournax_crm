<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerSquadPreset extends Model
{
    protected $fillable = [
        'user_id',
        'game_id',
        'name',
        'short_name',
        'country',
        'captain_name',
        'captain_email',
        'captain_phone',
        'players',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
            'players'    => 'array',
            'is_default' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }
}

