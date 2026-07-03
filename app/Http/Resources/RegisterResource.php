<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class RegisterResource extends JsonResource
{
    /** @var User */
    public $resource;

    public function toArray(Request $request): array
    {
        return [
            'id'       => $this->resource->id,
            'name'     => $this->resource->name,
            'username' => $this->resource->username,
            'email'    => $this->resource->email,
            'role'     => $this->resource->getRoleNames()->first(),
        ];
    }

    public function with(Request $request): array
    {
        $isResent = $this->resource->emailVerification?->resend_count > 0
            || $this->resource->emailVerification === null;

        return [
            'success' => true,
            'message' => 'Registration successful. Please check your email for the OTP to verify your account.',
        ];
    }
}
