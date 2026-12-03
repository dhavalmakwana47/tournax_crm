<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PlayerSquadPreset extends Model
{
    public const MAX_PER_USER = 5;

    protected $fillable = [
        'user_id',
        'game_id',
        'name',
        'short_name',
        'country',
        'captain_name',
        'captain_email',
        'captain_phone',
        'is_default',
    ];

    protected function casts(): array
    {
        return [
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

    public function players(): HasMany
    {
        return $this->hasMany(PlayerSquadPresetPlayer::class, 'preset_id')
            ->orderBy('sort_order')
            ->orderBy('id');
    }
}
