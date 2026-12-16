<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ScrimBookingStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ScrimBooking extends Model
{
    protected $fillable = [
        'reference_code',
        'scrim_session_id',
        'team_id',
        'booked_by',
        'status',
        'slot',
        'rejection_reason',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScrimBookingStatus::class,
            'slot' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    public function session(): BelongsTo
    {
        return $this->belongsTo(ScrimSession::class, 'scrim_session_id');
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function booker(): BelongsTo
    {
        return $this->belongsTo(User::class, 'booked_by');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
