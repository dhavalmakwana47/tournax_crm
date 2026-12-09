<?php

declare(strict_types=1);

namespace App\Http\Resources\Tournament;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ParseMatchResultsOcrResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        /** @var array<string, mixed> $payload */
        $payload = is_array($this->resource) ? $this->resource : [];

        return [
            'matched_teams'   => $payload['matched_teams'] ?? [],
            'unmatched_lines' => $payload['unmatched_lines'] ?? [],
            'warnings'        => $payload['warnings'] ?? [],
            'stats'           => $payload['stats'] ?? [],
        ];
    }
}

