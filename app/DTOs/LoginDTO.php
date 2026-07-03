<?php

declare(strict_types=1);

namespace App\DTOs;

final class LoginDTO
{
    public function __construct(
        public readonly string  $identifier,
        public readonly string  $password,
        public readonly bool    $isEmail,
        public readonly ?string $deviceId,
        public readonly ?string $deviceName,
        public readonly ?string $platform,
        public readonly ?string $appVersion,
        public readonly ?string $osVersion,
        public readonly ?string $fcmToken,
    ) {}

    public static function fromRequest(array $data): self
    {
        $identifier = trim($data['email_or_username'] ?? '');

        return new self(
            identifier:  $identifier,
            password:    $data['password'],
            isEmail:     filter_var($identifier, FILTER_VALIDATE_EMAIL) !== false,
            deviceId:    $data['device_id']    ?? null,
            deviceName:  $data['device_name']  ?? null,
            platform:    $data['platform']     ?? null,
            appVersion:  $data['app_version']  ?? null,
            osVersion:   $data['os_version']   ?? null,
            fcmToken:    $data['fcm_token']    ?? null,
        );
    }
}
