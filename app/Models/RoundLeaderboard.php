<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RoundLeaderboard extends Model
{
    public $timestamps = false;

    protected $fillable = ['round_id', 'team_id', 'matches', 'wins', 'kills', 'placement_points', 'points', 'rank'];

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
