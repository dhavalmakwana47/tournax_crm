<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\LoginDTO;
use App\Enums\LoginLogStatus;
use App\Models\User;
use App\Models\UserLoginLog;

class LoginHistoryService
{
    /**
     * Record a login attempt in the login log.
     * Accepts nullable User to support logging failed attempts before user resolves.
     */
    public function log(
        ?User $user,
        LoginDTO $dto,
        string $ipAddress,
        string $userAgent,
        LoginLogStatus $status,
    ): void {
        if ($user === null) {
            return;
        }

        UserLoginLog::create([
            'user_id'     => $user->id,
            'device_name' => $dto->deviceName,
            'platform'    => $dto->platform,
            'ip_address'  => $ipAddress,
            'user_agent'  => $userAgent,
            'login_at'    => now(),
            'status'      => $status->value,
        ]);
    }
}
