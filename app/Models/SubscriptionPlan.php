<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class SubscriptionPlan extends Model
{

    protected $fillable = [
        'name', 'slug', 'price', 'actual_price', 'one_time_price', 'one_time_actual_price',
        'currency', 'billing_cycle', 'is_active', 'is_custom', 'razorpay_plan_id', 'max_teams', 'max_tournaments', 'description',
    ];

    protected function casts(): array
    {
        return [
            'is_active'             => 'boolean',
            'is_custom'             => 'boolean',
            'price'                 => 'decimal:2',
            'actual_price'          => 'decimal:2',
            'one_time_price'        => 'decimal:2',
            'one_time_actual_price' => 'decimal:2',
        ];
    }

    public function userSubscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class, 'plan_id');
    }

    public function features(): BelongsToMany
    {
        return $this->belongsToMany(SubscriptionFeature::class, 'plan_features', 'plan_id', 'feature_id')
                    ->withPivot('value');
    }
}
