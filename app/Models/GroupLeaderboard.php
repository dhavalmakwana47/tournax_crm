<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class GroupLeaderboard extends Model
{
    public $timestamps = false;

    protected $fillable = ['group_id', 'team_id', 'matches', 'wins', 'kills', 'placement_points', 'points', 'rank'];

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
