<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\WebhookEventStatus;
use Illuminate\Database\Eloquent\Model;

class RazorpayWebhookEvent extends Model
{
    protected $fillable = [
        'event_id',
        'event',
        'entity_id',
        'razorpay_payment_id',
        'razorpay_subscription_id',
        'signature',
        'signature_valid',
        'status',
        'payload',
        'error_message',
        'processed_at',
    ];

    protected function casts(): array
    {
        return [
            'signature_valid' => 'boolean',
            'status'          => WebhookEventStatus::class,
            'payload'         => 'array',
            'processed_at'    => 'datetime',
        ];
    }
}

