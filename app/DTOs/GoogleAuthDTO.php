<?php

declare(strict_types=1);

namespace App\DTOs;

use App\Enums\RoleEnum;
use Laravel\Socialite\Contracts\User as SocialiteUser;

final readonly class GoogleAuthDTO
{
    public function __construct(
        public string $googleId,
        public string $email,
        public string $name,
        public ?string $avatar,
        public RoleEnum $role,
        public bool $emailVerified,
        public ?string $deviceId = null,
        public ?string $deviceName = null,
        public ?string $platform = null,
        public ?string $appVersion = null,
        public ?string $osVersion = null,
        public ?string $fcmToken = null,
    ) {}

    public static function fromSocialiteUser(SocialiteUser $socialiteUser, RoleEnum $role): self
    {
        $raw = method_exists($socialiteUser, 'getRaw') ? (array) $socialiteUser->getRaw() : [];
        $verified = (bool) ($raw['email_verified'] ?? $raw['verified_email'] ?? true);

        return new self(
            googleId:      trim((string) $socialiteUser->getId()),
            email:         trim(strtolower((string) $socialiteUser->getEmail())),
            name:          trim((string) ($socialiteUser->getName() ?: $socialiteUser->getNickname() ?: 'Player')),
            avatar:        $socialiteUser->getAvatar() ?: null,
            role:          $role,
            emailVerified: $verified,
        );
    }

    /**
     * @param array<string, mixed> $claims
     * @param array<string, mixed> $deviceData
     */
    public static function fromTokenClaims(array $claims, RoleEnum $role, array $deviceData = []): self
    {
        $verifiedClaim = $claims['email_verified'] ?? false;
        $emailVerified = $verifiedClaim === true || $verifiedClaim === 'true' || $verifiedClaim === 1 || $verifiedClaim === '1';

        return new self(
            googleId:      trim((string) ($claims['sub'] ?? '')),
            email:         trim(strtolower((string) ($claims['email'] ?? ''))),
            name:          trim((string) ($claims['name'] ?? $claims['given_name'] ?? 'Player')),
            avatar:        isset($claims['picture']) && is_string($claims['picture']) ? $claims['picture'] : null,
            role:          $role,
            emailVerified: $emailVerified,
            deviceId:      $deviceData['device_id'] ?? null,
            deviceName:    $deviceData['device_name'] ?? null,
            platform:      $deviceData['platform'] ?? null,
            appVersion:    $deviceData['app_version'] ?? null,
            osVersion:     $deviceData['os_version'] ?? null,
            fcmToken:      $deviceData['fcm_token'] ?? null,
        );
    }
}

