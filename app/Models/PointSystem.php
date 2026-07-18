<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PointSystem extends Model
{
    protected $table = 'point_systems';

    protected $fillable = [
        'group_id',
        'name',
        'code',
        'kill_point',
        'description',
        'is_default',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'kill_point' => 'float',
            'is_default' => 'boolean',
            'status'     => 'boolean',
        ];
    }

    public function group(): BelongsTo
    {
        return $this->belongsTo(Group::class);
    }

    public function rules(): HasMany
    {
        return $this->hasMany(PointSystemRule::class);
    }
}
