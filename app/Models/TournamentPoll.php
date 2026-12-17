<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PollScope;
use App\Enums\PollStatus;
use App\Enums\PollVoterScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TournamentPoll extends Model
{
    protected $fillable = [
        'tournament_id',
        'scrim_series_id',
        'scrim_session_id',
        'stage_id',
        'round_id',
        'match_id',
        'created_by',
        'title',
        'description',
        'scope',
        'voter_scope',
        'allow_multiple',
        'max_selections',
        'status',
        'opens_at',
        'closes_at',
    ];

    protected function casts(): array
    {
        return [
            'scope' => PollScope::class,
            'voter_scope' => PollVoterScope::class,
            'allow_multiple' => 'boolean',
            'max_selections' => 'integer',
            'status' => PollStatus::class,
            'opens_at' => 'datetime',
            'closes_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function scrimSeries(): BelongsTo
    {
        return $this->belongsTo(ScrimSeries::class, 'scrim_series_id');
    }

    public function scrimSession(): BelongsTo
    {
        return $this->belongsTo(ScrimSession::class, 'scrim_session_id');
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function options(): HasMany
    {
        return $this->hasMany(TournamentPollOption::class, 'poll_id')->orderBy('display_order')->orderBy('id');
    }

    public function votes(): HasMany
    {
        return $this->hasMany(TournamentPollVote::class, 'poll_id');
    }

    public function isOpenForVoting(): bool
    {
        if ($this->status !== PollStatus::Active) {
            return false;
        }

        $now = now();
        if ($this->opens_at !== null && $now->lt($this->opens_at)) {
            return false;
        }
        if ($this->closes_at !== null && $now->gt($this->closes_at)) {
            return false;
        }

        return true;
    }
}

