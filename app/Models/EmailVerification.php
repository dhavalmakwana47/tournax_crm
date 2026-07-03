<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EmailVerification extends Model
{
    protected $fillable = [
        'user_id',
        'otp',
        'expires_at',
        'attempts',
        'resend_count',
        'resend_window_start',
        'otp_locked_until',
        'last_sent_at',
    ];

    protected function casts(): array
    {
        return [
            'expires_at'          => 'datetime',
            'resend_window_start' => 'datetime',
            'otp_locked_until'    => 'datetime',
            'last_sent_at'        => 'datetime',
            'attempts'            => 'integer',
            'resend_count'        => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasExceededAttempts(): bool
    {
        return $this->attempts >= OtpConfig::MAX_ATTEMPTS;
    }

    /** Returns true if the OTP cooldown lock is still active. */
    public function isLocked(): bool
    {
        return $this->otp_locked_until !== null && $this->otp_locked_until->isFuture();
    }

    /** Returns remaining lock seconds (0 if not locked). */
    public function lockSecondsRemaining(): int
    {
        if (! $this->isLocked()) {
            return 0;
        }

        return (int) now()->diffInSeconds($this->otp_locked_until, false);
    }

    /** Returns remaining lock minutes string for human-readable message. */
    public function lockMinutesRemaining(): string
    {
        $seconds = $this->lockSecondsRemaining();

        if ($seconds <= 60) {
            return 'less than a minute';
        }

        return (string) (int) ceil($seconds / 60) . ' minute(s)';
    }

    public function hasExceededResendLimit(): bool
    {
        if ($this->resend_window_start === null) {
            return false;
        }

        if ($this->resend_window_start->diffInMinutes(now()) >= OtpConfig::RESEND_WINDOW_MINUTES) {
            return false;
        }

        return $this->resend_count >= OtpConfig::MAX_RESENDS;
    }
}
