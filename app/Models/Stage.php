<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\StageStatus;
use App\Enums\StageType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Stage extends Model
{
    protected $fillable = ['tournament_id', 'name', 'description', 'stage_type', 'order', 'status', 'start_at', 'end_at'];

    protected function casts(): array
    {
        return [
            'stage_type' => StageType::class,
            'status'     => StageStatus::class,
            'start_at'   => 'datetime',
            'end_at'     => 'datetime',
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function rounds(): HasMany
    {
        return $this->hasMany(Round::class);
    }

    public function groups(): HasManyThrough
    {
        return $this->hasManyThrough(Group::class, Round::class);
    }

    public function leaderboard(): HasMany
    {
        return $this->hasMany(StageLeaderboard::class);
    }

    public function qualificationRulesFrom(): HasMany
    {
        return $this->hasMany(QualificationRule::class, 'from_stage_id');
    }

    public function qualificationRulesTo(): HasMany
    {
        return $this->hasMany(QualificationRule::class, 'to_stage_id');
    }
}
