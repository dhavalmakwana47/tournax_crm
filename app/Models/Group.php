<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\GroupStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Group extends Model
{
    protected $fillable = ['round_id', 'name', 'description', 'display_order', 'status', 'start_at', 'end_at'];

    protected function casts(): array
    {
        return [
            'status'   => GroupStatus::class,
            'start_at' => 'datetime',
            'end_at'   => 'datetime',
        ];
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(Round::class);
    }

    public function teams(): BelongsToMany
    {
        return $this->belongsToMany(Team::class, 'group_team')
            ->withPivot('seed', 'joined_at');
    }

    /**
     * Matches hosted under this lobby (matches.group_id).
     */
    public function matches(): HasMany
    {
        return $this->hasMany(GameMatch::class, 'group_id');
    }

    /**
     * Matches this lobby participates in (including multi-group matches).
     */
    public function linkedMatches(): BelongsToMany
    {
        return $this->belongsToMany(GameMatch::class, 'group_match', 'group_id', 'match_id')
            ->withTimestamps();
    }

    public function pointSystems(): HasMany
    {
        return $this->hasMany(PointSystem::class);
    }

    public function leaderboard(): HasMany
    {
        return $this->hasMany(GroupLeaderboard::class);
    }
}
