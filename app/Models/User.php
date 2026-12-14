<?php

declare(strict_types=1);

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, HasRoles, HasApiTokens;

    public const STATUS_ACTIVE   = 1;
    public const STATUS_INACTIVE = 0;
    public const STATUS_BLOCKED  = 2;

    public const MAX_FAILED_ATTEMPTS = 5;
    public const LOCKOUT_MINUTES     = 15;

    protected $fillable = [
        'name',
        'username',
        'email',
        'google_id',
        'avatar',
        'password',
        'status',
        'failed_login_attempts',
        'locked_until',
        'last_login_at',
        'last_activity_date',
        'web_last_activity_date',
        'email_verified_at',
        'gemini_api_key',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'gemini_api_key',
    ];

    protected static function booted(): void
    {
        static::creating(function (User $user): void {
            if (! is_string($user->avatar) || trim($user->avatar) === '') {
                $user->avatar = self::randomDefaultAvatar();
            }
        });
    }

    /**
     * @return list<string>
     */
    public static function defaultAvatars(): array
    {
        $configured = config('avatars.defaults', []);

        return is_array($configured) ? array_values($configured) : [];
    }

    public static function randomDefaultAvatar(): ?string
    {
        $avatars = self::defaultAvatars();
        if ($avatars === []) {
            return null;
        }

        return $avatars[array_rand($avatars)];
    }

    public function resolvedAvatarUrl(): string
    {
        if (is_string($this->avatar) && trim($this->avatar) !== '') {
            return trim($this->avatar);
        }

        $avatars = self::defaultAvatars();
        if ($avatars === []) {
            return '/images/avatars/avatar-01.jpg';
        }

        $seed = (string) ($this->id ?: $this->username ?: $this->email ?: 'player');
        $index = abs(crc32($seed)) % count($avatars);

        return $avatars[$index];
    }

    protected function casts(): array
    {
        return [
            'email_verified_at'      => 'datetime',
            'password'               => 'hashed',
            'gemini_api_key'         => 'encrypted',
            'locked_until'           => 'datetime',
            'last_login_at'          => 'datetime',
            'last_activity_date'     => 'datetime',
            'web_last_activity_date' => 'datetime',
            'failed_login_attempts'  => 'integer',
            'status'                 => 'integer',
        ];
    }

    public function devices(): HasMany
    {
        return $this->hasMany(UserDevice::class);
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(UserLoginLog::class);
    }

    public function emailVerification(): HasOne
    {
        return $this->hasOne(EmailVerification::class);
    }

    public function organization(): HasOne
    {
        return $this->hasOne(Organization::class);
    }

    public function participationRequests(): HasMany
    {
        return $this->hasMany(TournamentParticipationRequest::class, 'user_id');
    }

    public function gameProfiles(): HasMany
    {
        return $this->hasMany(PlayerGameProfile::class);
    }

    public function playerSlots(): HasMany
    {
        return $this->hasMany(Player::class, 'user_id');
    }

    public function hasGeminiApiKey(): bool
    {
        return is_string($this->gemini_api_key) && trim($this->gemini_api_key) !== '';
    }

    public function maskedGeminiApiKey(): ?string
    {
        if (! $this->hasGeminiApiKey()) {
            return null;
        }

        $key = trim((string) $this->gemini_api_key);
        if (strlen($key) <= 10) {
            return str_repeat('•', strlen($key));
        }

        return substr($key, 0, 6) . str_repeat('•', max(4, strlen($key) - 10)) . substr($key, -4);
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(UserSubscription::class);
    }

    public function activeSubscription(): HasOne
    {
        return $this->hasOne(UserSubscription::class)
            ->where('status', \App\Enums\SubscriptionStatus::Active->value)
            ->latest();
    }

    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    public function isBlocked(): bool
    {
        return $this->status === self::STATUS_BLOCKED;
    }

    public function isLocked(): bool
    {
        return $this->locked_until !== null && $this->locked_until->isFuture();
    }

    public function isEmailVerified(): bool
    {
        return $this->email_verified_at !== null;
    }

    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    public function hasGoogleLinked(): bool
    {
        return $this->google_id !== null && $this->google_id !== '';
    }

    public function incrementFailedAttempts(): void
    {
        $this->increment('failed_login_attempts');

        if ($this->failed_login_attempts >= self::MAX_FAILED_ATTEMPTS) {
            $this->locked_until = now()->addMinutes(self::LOCKOUT_MINUTES);
            $this->save();
        }
    }

    public function resetFailedAttempts(): void
    {
        $this->update([
            'failed_login_attempts' => 0,
            'locked_until'          => null,
        ]);
    }
}
