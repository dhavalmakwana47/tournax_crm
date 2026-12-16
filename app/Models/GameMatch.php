<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MatchStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class GameMatch extends Model
{
    protected $table = 'matches';

    protected $fillable = [
        'group_id', 'scrim_session_id', 'match_number', 'name', 'map',
        'room_id', 'room_password', 'room_published_at',
        'scheduled_at', 'started_at', 'ended_at', 'status',
    ];

    protected function casts(): array
    {
        return [
            'status'            => MatchStatus::class,
            'scheduled_at'      => 'datetime',
            'started_at'        => 'datetime',
            'ended_at'          => 'datetime',
            'room_published_at' => 'datetime',
        ];
    }

    public function hasPublishedRoom(): bool
    {
        return $this->room_published_at !== null && trim((string) $this->room_id) !== '';
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function scrimSession(): BelongsTo
    {
        return $this->belongsTo(ScrimSession::class, 'scrim_session_id');
    }

    public function isScrimMatch(): bool
    {
        return $this->scrim_session_id !== null;
    }

    public function isTournamentMatch(): bool
    {
        return $this->group_id !== null && $this->scrim_session_id === null;
    }

    public function matchTeams(): HasMany
    {
        return $this->hasMany(MatchTeam::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'match_team', 'match_id', 'team_id')
            ->withPivot('slot', 'lane', 'status')
            ->orderByPivot('slot', 'asc');
    }

    public function results(): HasMany
    {
        return $this->hasMany(MatchResult::class, 'match_id');
    }

    public function playerResults(): HasMany
    {
        return $this->hasMany(PlayerResult::class, 'match_id');
    }

    public function liveScores(): HasMany
    {
        return $this->hasMany(LiveMatchScore::class, 'match_id');
    }

    public function logs(): HasMany
    {
        return $this->hasMany(MatchLog::class, 'match_id');
    }

    public function submissions(): HasMany
    {
        return $this->hasMany(MatchResultSubmission::class, 'match_id')->orderByDesc('created_at');
    }
}
