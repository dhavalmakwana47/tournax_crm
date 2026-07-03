<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Laravel\Sanctum\NewAccessToken;

class LoginResource extends JsonResource
{
    /** @var array{token: NewAccessToken, user: User} */
    private array $payload;

    /**
     * @param  array{token: NewAccessToken, user: User}  $payload
     */
    public function __construct(array $payload)
    {
        parent::__construct($payload);
        $this->payload = $payload;
    }

    public function toArray(Request $request): array
    {
        $token = $this->payload['token'];
        $user  = $this->payload['user'];

        return [
            'access_token' => $token->plainTextToken,
            'token_type'   => 'Bearer',
            'expires_at'   => $token->accessToken->expires_at?->toISOString(),
            'user'         => [
                'id'          => $user->id,
                'name'        => $user->name,
                'username'    => $user->username,
                'email'       => $user->email,
                'role'        => $user->getRoleNames()->first(),
                'permissions' => $user->getAllPermissions()->pluck('name')->values(),
            ],
        ];
    }

    public function with(Request $request): array
    {
        return [
            'success' => true,
            'message' => 'Login successful.',
        ];
    }
}
