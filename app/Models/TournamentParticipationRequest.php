<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ParticipationRequestStatusEnum;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentParticipationRequest extends Model
{
    protected $fillable = [
        'tournament_id',
        'user_id',
        'reference_code',
        'team_name',
        'short_name',
        'country',
        'captain_name',
        'captain_email',
        'captain_phone',
        'players',
        'status',
        'reviewed_by',
        'reviewed_at',
        'rejection_reason',
        'approved_team_id',
    ];

    protected function casts(): array
    {
        return [
            'players'     => 'array',
            'status'      => ParticipationRequestStatusEnum::class,
            'reviewed_at' => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

    public function approvedTeam(): BelongsTo
    {
        return $this->belongsTo(Team::class, 'approved_team_id');
    }
}

