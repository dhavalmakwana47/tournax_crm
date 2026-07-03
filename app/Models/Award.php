<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AwardType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Award extends Model
{
    public $timestamps = false;

    protected $fillable = ['tournament_id', 'team_id', 'player_id', 'award_type', 'value'];

    protected function casts(): array
    {
        return [
            'award_type' => AwardType::class,
        ];
    }

    public function tournament(): BelongsTo
    {
        return $this->belongsTo(Tournament::class);
    }

    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function player(): BelongsTo
    {
        return $this->belongsTo(Player::class);
    }
}
