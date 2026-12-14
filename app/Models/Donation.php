<?php

namespace App\Models;

use App\Enums\DonationStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Donation extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'donor_name',
        'donor_email',
        'donor_phone',
        'amount',
        'currency',
        'message',
        'is_anonymous',
        'accepted_terms',
        'status',
        'receipt_number',
        'razorpay_order_id',
        'razorpay_payment_id',
        'razorpay_signature',
        'failure_reason',
        'paid_at',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'is_anonymous' => 'boolean',
            'accepted_terms' => 'boolean',
            'status' => DonationStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', DonationStatus::Paid);
    }

    public function scopeRecentFirst(Builder $query): Builder
    {
        return $query->orderByDesc('paid_at')->orderByDesc('id');
    }

    public function displayDonorName(): string
    {
        return $this->is_anonymous ? 'Anonymous Supporter' : $this->donor_name;
    }
}

