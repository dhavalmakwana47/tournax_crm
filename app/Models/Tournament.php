<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Traits\HasWhatsAppNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Tournament extends Model
{
    use HasWhatsAppNumber;

    protected $fillable = [
        'game_id', 'name', 'slug', 'obs_token', 'description', 'whatsapp_number', 'mode', 'tournament_type',
        'status', 'max_teams', 'max_players_per_team', 'start_date', 'end_date',
        'points_system_id', 'created_by',
    ];

    protected static function booted(): void
    {
        static::creating(function (Tournament $tournament): void {
            if (empty($tournament->obs_token)) {
                $tournament->obs_token = Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'mode'             => TournamentMode::class,
            'tournament_type'  => TournamentType::class,
            'status'           => TournamentStatus::class,
            'start_date'       => 'datetime',
            'end_date'         => 'datetime',
        ];
    }

    public function game(): BelongsTo
    {
        return $this->belongsTo(Game::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function settings(): HasOne
    {
        return $this->hasOne(TournamentSetting::class);
    }

    public function stages(): HasMany
    {
        return $this->hasMany(Stage::class);
    }

    public function tournamentTeams(): HasMany
    {
        return $this->hasMany(TournamentTeam::class);
    }

    public function participationRequests(): HasMany
    {
        return $this->hasMany(TournamentParticipationRequest::class);
    }

    public function leaderboard(): HasMany
    {
        return $this->hasMany(TournamentLeaderboard::class);
    }

    public function awards(): HasMany
    {
        return $this->hasMany(Award::class);
    }

    public function polls(): HasMany
    {
        return $this->hasMany(TournamentPoll::class);
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class);
    }
}
