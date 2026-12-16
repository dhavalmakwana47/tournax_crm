<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ScrimSessionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrimSession extends Model
{
    protected $fillable = [
        'scrim_series_id',
        'slot_template_id',
        'session_date',
        'status',
        'points_system_id',
        'booking_opens_at',
        'booking_closes_at',
        'starts_at',
        'ends_at',
    ];

    protected function casts(): array
    {
        return [
            'status' => ScrimSessionStatus::class,
            'session_date' => 'date',
            'booking_opens_at' => 'datetime',
            'booking_closes_at' => 'datetime',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(ScrimSeries::class, 'scrim_series_id');
    }

    public function slotTemplate(): BelongsTo
    {
        return $this->belongsTo(ScrimSlotTemplate::class, 'slot_template_id');
    }

    public function pointSystem(): BelongsTo
    {
        return $this->belongsTo(PointSystem::class, 'points_system_id');
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(ScrimBooking::class);
    }

    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class, 'scrim_session_id')->orderBy('match_number');
    }

    public function standings(): HasMany
    {
        return $this->hasMany(ScrimSessionStanding::class)->orderBy('rank');
    }
}
