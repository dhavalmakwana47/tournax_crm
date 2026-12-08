<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportMatchResultsResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $summary */
        $summary = is_array($this->resource) ? $this->resource : [];

        return [
            'teams_recorded'   => (int) ($summary['teams_recorded'] ?? 0),
            'players_recorded' => (int) ($summary['players_recorded'] ?? 0),
            'rows_processed'   => (int) ($summary['rows_processed'] ?? 0),
            'tournament_id'    => (int) ($summary['tournament_id'] ?? 0),
            'match_id'         => (int) ($summary['match_id'] ?? 0),
            'report'           => $summary['report'] ?? null,
        ];
    }
}

