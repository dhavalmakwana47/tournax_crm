<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use App\DTOs\Tournament\TournamentCopilotResultDTO;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class TournamentCopilotResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var TournamentCopilotResultDTO $result */
        $result = $this->resource;

        return [
            'tournament' => $result->tournament,
            'stages_blueprint' => $result->stagesBlueprint,
            'point_system' => $result->pointSystem,
            'teams_seed' => $result->teamsSeed,
            'warnings' => $result->warnings,
            'key_source' => $result->keySource,
        ];
    }
}
