<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrimSessionStanding extends Model
{
    protected $fillable = [
        'scrim_session_id',
        'team_id',
        'rank',
        'matches',
        'wins',
        'kills',
        'placement_points',
        'kill_points',
        'points',
    ];

    public function session(): BelongsTo
    {
        return $this->belongsTo(ScrimSession::class, 'scrim_session_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
