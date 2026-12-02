<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PlayerRole;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerGameProfile extends Model
{
    protected $fillable = [
        'user_id',
        'game_id',
        'in_game_name',
        'game_uid',
        'preferred_role',
    ];

    protected function casts(): array
    {
        return [
            'preferred_role' => PlayerRole::class,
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

