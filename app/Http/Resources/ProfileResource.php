<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'username'          => $this->username,
            'email'             => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'status'            => $this->status,
            'last_login_at'     => $this->last_login_at?->toISOString(),
            'role'              => $this->getRoleNames()->first(),
        ];
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'Profile retrieved successfully.',
        ];
    }
}
