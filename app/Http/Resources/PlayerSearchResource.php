<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Enums\RoleEnum;
use App\Models\PlayerGameProfile;
use BackedEnum;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class PlayerSearchResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $canViewEmail = $request->user()?->hasRole(RoleEnum::Organizer->value) ?? false;

        return [
            'id'            => $this->id,
            'name'          => $this->name,
            'username'      => $this->username,
            'avatar'        => $this->resolvedAvatarUrl(),
            'email'         => $this->when($canViewEmail, $this->email),
            'game_profiles' => $this->whenLoaded('gameProfiles', fn (): array => $this->gameProfiles->map(
                fn (PlayerGameProfile $profile): array => [
                    'game_id'        => $profile->game_id,
                    'game_name'      => $profile->game?->name,
                    'in_game_name'   => $profile->in_game_name,
                    'game_uid'       => $profile->game_uid,
                    'preferred_role' => $profile->preferred_role instanceof BackedEnum
                        ? (string) $profile->preferred_role->value
                        : (string) ($profile->preferred_role ?? ''),
                ],
            )->values()->all()),
        ];
    }
}
