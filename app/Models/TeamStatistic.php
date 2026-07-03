<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamStatistic extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'team_id', 'tournament_id', 'matches', 'wins', 'kills', 'deaths',
        'average_rank', 'average_points', 'highest_finish',
    ];

    protected function casts(): array
    {
        return [
            'average_rank'   => 'decimal:2',
            'average_points' => 'decimal:2',
        ];
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }
}
