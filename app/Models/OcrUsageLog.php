<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiFeature;
use App\Enums\OcrDriver;
use App\Enums\OcrUsageStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OcrUsageLog extends Model
{
    protected $fillable = [
        'user_id',
        'match_id',
        'driver',
        'feature',
        'model',
        'key_source',
        'images_count',
        'prompt_tokens',
        'candidates_tokens',
        'total_tokens',
        'status',
        'error_message',
        'duration_ms',
    ];

    protected function casts(): array
    {
        return [
            'driver' => OcrDriver::class,
            'feature' => AiFeature::class,
            'status' => OcrUsageStatus::class,
            'images_count' => 'integer',
            'prompt_tokens' => 'integer',
            'candidates_tokens' => 'integer',
            'total_tokens' => 'integer',
            'duration_ms' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function match(): BelongsTo
    {
        return $this->belongsTo(GameMatch::class, 'match_id');
    }
}
