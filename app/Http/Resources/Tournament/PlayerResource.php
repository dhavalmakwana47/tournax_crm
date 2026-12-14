<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\Enums\RoleEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'          => $this->id,
            'user_id'     => $this->user_id,
            'name'        => $this->name,
            'game_uid'    => $this->game_uid,
            'role'        => $this->role?->value ?? $this->role,
            'country'     => $this->country,
            'status'      => $this->status?->value ?? $this->status,
            'claim_token' => $this->when(
                $this->user_id === null && ($request->user()?->hasRole(RoleEnum::Organizer->value) ?? false),
                $this->claim_token,
            ),
            'user'     => $this->when($this->user_id !== null, function () {
                $u = $this->user;
                if (! $u) return null;
                return [
                    'id'       => $u->id,
                    'name'     => $u->name,
                    'username' => $u->username,
                    'avatar'   => $u->resolvedAvatarUrl(),
                    'email'    => $u->email,
                ];
            }),
        ];
    }
}
