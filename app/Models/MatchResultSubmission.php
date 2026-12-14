<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\MatchSubmissionStatus;
use App\Enums\MatchSubmissionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MatchResultSubmission extends Model
{
    protected $fillable = [
        'match_id',
        'team_id',
        'submitted_by',
        'type',
        'status',
        'claimed_rank',
        'claimed_kills',
        'reason',
        'image_paths',
        'reviewed_by',
        'reviewed_at',
        'organizer_note',
    ];

    protected function casts(): array
    {
        return [
            'type'          => MatchSubmissionType::class,
            'status'        => MatchSubmissionStatus::class,
            'claimed_rank'  => 'integer',
            'claimed_kills' => 'integer',
            'image_paths'   => 'array',
            'reviewed_at'   => 'datetime',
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

    public function submittedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}

