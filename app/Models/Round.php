<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RoundStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Round extends Model
{
    protected $fillable = ['stage_id', 'name', 'description', 'round_number', 'number_of_groups', 'status', 'start_at', 'end_at'];

    protected function casts(): array
    {
        return [
            'status'   => RoundStatus::class,
            'start_at' => 'datetime',
            'end_at'   => 'datetime',
        ];
    }

    public function stage(): BelongsTo
    {
        return $this->belongsTo(Stage::class);
    }

    public function groups(): HasMany
    {
        return $this->hasMany(Group::class);
    }

    public function leaderboard(): HasMany
    {
        return $this->hasMany(RoundLeaderboard::class);
    }
}
