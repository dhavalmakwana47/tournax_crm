<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentLeaderboard extends Model
{
    public $timestamps = false;

    protected $fillable = ['tournament_id', 'team_id', 'matches', 'wins', 'kills', 'placement_points', 'points', 'rank'];

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
