<?php

declare(strict_types=1);

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class GameResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id'                => $this->id,
            'name'              => $this->name,
            'slug'              => $this->slug,
            'icon_url'          => $this->icon_url,
            'description'       => $this->description,
            'is_active'         => $this->is_active,
            'tournaments_count' => $this->whenCounted('tournaments'),
            'teams_count'       => $this->whenCounted('teams'),
            'players_count'     => $this->whenCounted('players'),
            'created_at'        => $this->created_at?->toISOString(),
            'updated_at'        => $this->updated_at?->toISOString(),
        ];
    }
}
