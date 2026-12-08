<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportTeamsPlayersResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $summary */
        $summary = is_array($this->resource) ? $this->resource : [];

        return [
            'teams_created'   => (int) ($summary['teams_created'] ?? 0),
            'players_created' => (int) ($summary['players_created'] ?? 0),
            'teams_skipped'   => (int) ($summary['teams_skipped'] ?? 0),
            'rows_processed'  => (int) ($summary['rows_processed'] ?? 0),
            'report'          => $summary['report'] ?? null,
        ];
    }
}

