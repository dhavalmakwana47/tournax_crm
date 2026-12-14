<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TournamentPollOption extends Model
{
    protected $fillable = [
        'poll_id',
        'team_id',
        'player_id',
        'label',
        'display_order',
        'votes_count',
    ];

    protected function casts(): array
    {
        return [
            'display_order' => 'integer',
            'votes_count' => 'integer',
        ];
    }

    public function poll(): BelongsTo
    {
        return $this->belongsTo(TournamentPoll::class, 'poll_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }

    public function votes(): HasMany
    {
        return $this->hasMany(TournamentPollVote::class, 'option_id');
    }
}

