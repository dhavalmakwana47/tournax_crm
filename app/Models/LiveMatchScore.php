<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiveMatchScore extends Model
{
    protected $fillable = [
        'match_id',
        'team_id',
        'alive_players',
        'knocked_players',
        'is_eliminated',
        'eliminated_rank',
        'kills',
        'bonus_points',
        'penalty_points',
        'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'alive_players'   => 'integer',
            'knocked_players' => 'integer',
            'is_eliminated'   => 'boolean',
            'eliminated_rank' => 'integer',
            'kills'           => 'integer',
            'bonus_points'    => 'integer',
            'penalty_points'  => 'integer',
        ];
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function updatedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}

