<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerStatistic extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'player_id', 'tournament_id', 'kills', 'damage', 'headshots',
        'assists', 'revives', 'average_finish', 'mvp_count',
    ];

    protected function casts(): array
    {
        return [
            'average_finish' => 'decimal:2',
        ];
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }
}
