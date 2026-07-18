<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PointSystemRule extends Model
{
    protected $table = 'point_system_rules';

    protected $fillable = [
        'point_system_id',
        'placement',
        'placement_points',
    ];

    protected function casts(): array
    {
        return [
            'placement'        => 'integer',
            'placement_points' => 'float',
        ];
    }

    public function pointSystem(): BelongsTo
    {
        return $this->belongsTo(PointSystem::class);
    }
}
