<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerResult extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'match_id', 'team_id', 'player_id', 'kills', 'assists', 'damage',
        'headshots', 'revives', 'healing', 'survival_time', 'finishes',
    ];

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
