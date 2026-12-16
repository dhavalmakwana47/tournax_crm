<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ScrimSlotTemplate extends Model
{
    protected $fillable = [
        'scrim_series_id',
        'label',
        'start_time',
        'end_time',
        'capacity',
        'sort_order',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
        ];
    }

    public function series(): BelongsTo
    {
        return $this->belongsTo(ScrimSeries::class, 'scrim_series_id');
    }

    public function sessions(): HasMany
    {
        return $this->hasMany(ScrimSession::class, 'slot_template_id');
    }

    public function resolvedCapacity(): int
    {
        if ($this->capacity !== null) {
            return (int) $this->capacity;
        }

        return (int) ($this->series?->max_teams_per_slot ?? 16);
    }

    public function displayLabel(): string
    {
        if (is_string($this->label) && trim($this->label) !== '') {
            return $this->label;
        }

        $start = \App\Support\TimeDisplay::clock(substr((string) $this->start_time, 0, 5))
            ?? substr((string) $this->start_time, 0, 5);
        $end = \App\Support\TimeDisplay::clock(substr((string) $this->end_time, 0, 5))
            ?? substr((string) $this->end_time, 0, 5);

        return $start.' - '.$end;
    }
}
