<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AppErrorLog extends Model
{
    protected $table = 'app_error_logs';

    protected $fillable = [
        'user_id',
        'user_email',
        'error_message',
        'stack_trace',
        'platform',
        'app_version',
        'device',
        'url_or_route',
    ];

    protected function casts(): array
    {
        return [
            'user_id'    => 'integer',
            'created_at' => 'datetime',
            'updated_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}

