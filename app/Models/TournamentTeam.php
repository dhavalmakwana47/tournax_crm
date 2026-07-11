<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TournamentTeamStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TournamentTeam extends Model
{
    protected $table = 'tournament_team';

    public $timestamps = false;

    protected $fillable = ['tournament_id', 'team_id', 'seed', 'status', 'registered_at'];

    protected function casts(): array
    {
        return [
            'status'        => TournamentTeamStatus::class,
            'registered_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }
}
