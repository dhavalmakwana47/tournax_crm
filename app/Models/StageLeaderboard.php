<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StageLeaderboard extends Model
{
    public $timestamps = false;

    protected $fillable = ['stage_id', 'team_id', 'matches', 'wins', 'kills', 'placement_points', 'points', 'rank'];

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
