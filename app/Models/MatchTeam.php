<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MatchTeamStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchTeam extends Model
{
    public $timestamps = false;

    protected $fillable = ['match_id', 'team_id', 'slot', 'lane', 'status'];

    protected function casts(): array
    {
        return [
            'status' => MatchTeamStatus::class,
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
}
