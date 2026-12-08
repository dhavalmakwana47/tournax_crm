<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ImportRoundSeedingResultResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $summary */
        $summary = is_array($this->resource) ? $this->resource : [];

        return [
            'assigned'       => (int) ($summary['assigned'] ?? 0),
            'updated'        => (int) ($summary['updated'] ?? 0),
            'skipped'        => (int) ($summary['skipped'] ?? 0),
            'rows_processed' => (int) ($summary['rows_processed'] ?? 0),
            'tournament_id'  => (int) ($summary['tournament_id'] ?? 0),
            'round_name'     => (string) ($summary['round_name'] ?? ''),
            'report'         => $summary['report'] ?? null,
        ];
    }
}

