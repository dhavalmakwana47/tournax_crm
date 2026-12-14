<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentPollVote extends Model
{
    protected $fillable = [
        'poll_id',
        'option_id',
        'user_id',
        'voter_key',
    ];

    public function poll(): BelongsTo
    {
        return $this->belongsTo(TournamentPoll::class, 'poll_id');
    }

    public function option(): BelongsTo
    {
        return $this->belongsTo(TournamentPollOption::class, 'option_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

