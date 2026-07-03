<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TeamAdvancement extends Model
{
    public $updatedAt = false;

    protected $fillable = [
        'team_id', 'from_stage_id', 'from_round_id', 'from_group_id',
        'to_stage_id', 'to_round_id', 'to_group_id',
        'qualified_by', 'qualified_value',
    ];

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function fromStage(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'from_stage_id');
    }

    public function toStage(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'to_stage_id');
    }

    public function fromRound(): BelongsTo
    {
        return $this->belongsTo(Round::class, 'from_round_id');
    }

    public function toRound(): BelongsTo
    {
        return $this->belongsTo(Round::class, 'to_round_id');
    }

    public function fromGroup(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'from_group_id');
    }

    public function toGroup(): BelongsTo
    {
        return $this->belongsTo(Group::class, 'to_group_id');
    }
}
