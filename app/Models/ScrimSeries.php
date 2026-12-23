<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\ScrimSeriesStatus;
use App\Enums\TournamentMode;
use App\Traits\HasWhatsAppNumber;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Support\Str;

class ScrimSeries extends Model
{
    use HasWhatsAppNumber;

    protected $table = 'scrim_series';

    protected $fillable = [
        'game_id',
        'created_by',
        'name',
        'slug',
        'obs_token',
        'description',
        'whatsapp_number',
        'mode',
        'status',
        'start_date',
        'end_date',
        'days_of_week',
        'matches_per_session',
        'max_teams_per_slot',
        'max_players_per_team',
        'points_system_id',
        'auto_confirm_bookings',
        'booking_opens_hours_before',
        'booking_closes_minutes_before',
    ];

    protected static function booted(): void
    {
        static::creating(function (ScrimSeries $series): void {
            if (empty($series->slug)) {
                $series->slug = Str::slug($series->name).'-'.Str::lower(Str::random(6));
            }
            if (empty($series->obs_token)) {
                $series->obs_token = Str::random(32);
            }
        });
    }

    protected function casts(): array
    {
        return [
            'mode' => TournamentMode::class,
            'status' => ScrimSeriesStatus::class,
            'start_date' => 'date',
            'end_date' => 'date',
            'days_of_week' => 'array',
            'auto_confirm_bookings' => 'boolean',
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

    public function pointSystem(): BelongsTo
    {
        return $this->belongsTo(PointSystem::class, 'points_system_id');
    }

    public function customPointSystems(): HasMany
    {
        return $this->hasMany(PointSystem::class, 'scrim_series_id')->orderBy('name');
    }

    public function slotTemplates(): HasMany
    {
        return $this->hasMany(ScrimSlotTemplate::class)->orderBy('sort_order')->orderBy('start_time');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ScrimSession::class);
    }

    public function bookings(): HasManyThrough
    {
        return $this->hasManyThrough(ScrimBooking::class, ScrimSession::class);
    }
}
