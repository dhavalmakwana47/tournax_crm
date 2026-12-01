<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\LeaderboardType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TournamentSetting extends Model
{
    protected $fillable = [
        'tournament_id', 'registration_start', 'registration_end',
        'registration_form_enabled',
        'check_in_enabled', 'allow_substitute', 'auto_qualify',
        'leaderboard_type', 'rules',
    ];

    protected function casts(): array
    {
        return [
            'registration_start'        => 'datetime',
            'registration_end'          => 'datetime',
            'registration_form_enabled' => 'boolean',
            'check_in_enabled'          => 'boolean',
            'allow_substitute'   => 'boolean',
            'auto_qualify'       => 'boolean',
            'leaderboard_type'   => LeaderboardType::class,
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }
}
