<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlayerSquadPresetPlayer extends Model
{
    protected $fillable = [
        'preset_id',
        'user_id',
        'name',
        'game_uid',
        'role',
        'country',
        'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'preset_id'  => 'integer',
            'user_id'    => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function preset(): BelongsTo
    {
        return $this->belongsTo(PlayerSquadPreset::class, 'preset_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}

