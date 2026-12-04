<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\PaymentProvider;
use App\Enums\PaymentType;
use App\Enums\SubscriptionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserSubscription extends Model
{
    protected $fillable = [
        'user_id',
        'plan_id',
        'status',
        'start_date',
        'end_date',
        'auto_renew',
        'payment_provider',
        'payment_type',
        'provider_subscription_id',
        'razorpay_order_id',
        'razorpay_subscription_id',
        'razorpay_payment_id',
    ];

    protected $casts = [
        'start_date'       => 'date',
        'end_date'         => 'date',
        'auto_renew'       => 'boolean',
        'status'           => SubscriptionStatus::class,
        'payment_provider' => PaymentProvider::class,
        'payment_type'     => PaymentType::class,
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function plan(): BelongsTo
    {
        return $this->belongsTo(SubscriptionPlan::class, 'plan_id');
    }
}
