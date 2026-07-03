<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\QualificationRuleType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class QualificationRule extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'from_stage_id', 'to_stage_id', 'top_n',
        'minimum_points', 'minimum_rank', 'rule_type',
    ];

    protected function casts(): array
    {
        return [
            'rule_type' => QualificationRuleType::class,
        ];
    }

    public function fromStage(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'from_stage_id');
    }

    public function toStage(): BelongsTo
    {
        return $this->belongsTo(Stage::class, 'to_stage_id');
    }
}
