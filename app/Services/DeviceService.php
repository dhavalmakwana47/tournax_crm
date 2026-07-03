<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\LoginDTO;
use App\Models\User;
use App\Models\UserDevice;

class DeviceService
{
    /**
     * Create or update device record for the user.
     * If no device_id provided, skip silently.
     */
    public function upsert(User $user, LoginDTO $dto): ?UserDevice
    {
        if ($dto->deviceId === null) {
            return null;
        }

        /** @var UserDevice $device */
        $device = UserDevice::updateOrCreate(
            [
                'user_id'   => $user->id,
                'device_id' => $dto->deviceId,
            ],
            [
                'device_name'  => $dto->deviceName,
                'platform'     => $dto->platform,
                'app_version'  => $dto->appVersion,
                'os_version'   => $dto->osVersion,
                'fcm_token'    => $dto->fcmToken,
                'last_used_at' => now(),
            ]
        );

        return $device;
    }
}
