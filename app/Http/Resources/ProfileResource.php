<?php

declare(strict_types=1);

namespace App\Http\Resources;

use App\Models\OrganizationLink;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class ProfileResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'           => $this->id,
            'name'         => $this->name,
            'username'     => $this->username,
            'avatar'       => $this->resolvedAvatarUrl(),
            'organization' => $this->whenLoaded('organization', fn () => $this->organization ? [
                'id'            => $this->organization->id,
                'name'          => $this->organization->name,
                'contact_email' => $this->organization->contact_email,
                'description'   => $this->organization->description,
                'logo_url'      => $this->organization->logoPublicUrl(),
                'links'         => $this->organization->relationLoaded('links')
                    ? $this->organization->links->map(static fn (OrganizationLink $link): array => [
                        'title' => $link->title,
                        'url'   => $link->url,
                    ])->values()->all()
                    : [],
            ] : null),
            'email'             => $this->email,
            'email_verified_at' => $this->email_verified_at?->toISOString(),
            'has_password'          => $this->hasPassword(),
            'google_connected'      => $this->hasGoogleLinked(),
            'has_gemini_api_key'    => $this->hasGeminiApiKey(),
            'gemini_api_key_masked' => $this->maskedGeminiApiKey(),
            'status'                => $this->status,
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
