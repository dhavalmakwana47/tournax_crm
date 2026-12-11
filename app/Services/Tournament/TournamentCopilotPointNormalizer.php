<?php

declare(strict_types=1);

namespace App\Services\Tournament;

final class TournamentCopilotPointNormalizer
{
    public function __construct(
        private readonly TournamentCopilotValueNormalizer $values,
    ) {}

    /**
     * @param  array<string, mixed>  $source
     * @param  list<string>  $warnings
     * @return array<string, mixed>
     */
    public function normalize(array $source, array &$warnings): array
    {
        [$placements, $usedDefault] = $this->placements($source['placement_points'] ?? null);
        if ($usedDefault) {
            $warnings[] = 'Placement points were incomplete, so a PMGC-style table was applied.';
        }

        $kill = is_numeric($source['kill_point'] ?? null) ? (float) $source['kill_point'] : 1.0;

        return [
            'name' => $this->values->clip($source['name'] ?? '', $this->values->limit('name'), 'PMGC Standard'),
            'kill_point' => round(max(0, min((float) $this->values->limit('max_kill_point'), $kill)), 2),
            'placement_points' => $placements,
        ];
    }

    /**
     * @return array{0: array<string, int>, 1: bool}
     */
    private function placements(mixed $raw): array
    {
        $map = $this->readPlacements($raw);
        $usedDefault = $map === [];
        if ($usedDefault) {
            $map = $this->defaultPlacements();
        }

        $normalized = [];
        for ($rank = 1; $rank <= $this->values->limit('placement_ranks'); $rank++) {
            $normalized[(string) $rank] = $map[$rank] ?? 0;
        }

        return [$normalized, $usedDefault];
    }

    /**
     * @return array<int, int>
     */
    private function readPlacements(mixed $raw): array
    {
        if (! is_array($raw)) {
            return [];
        }

        return array_is_list($raw) ? $this->readPlacementRows($raw) : $this->readPlacementMap($raw);
    }

    /**
     * @param  list<mixed>  $rows
     * @return array<int, int>
     */
    private function readPlacementRows(array $rows): array
    {
        $map = [];
        foreach ($rows as $row) {
            if (! is_array($row)) {
                continue;
            }
            $rank = (int) ($row['placement'] ?? $row['rank'] ?? 0);
            $points = $row['points'] ?? $row['placement_points'] ?? null;
            $this->putPlacement($map, $rank, $points);
        }

        return $map;
    }

    /**
     * @param  array<mixed, mixed>  $raw
     * @return array<int, int>
     */
    private function readPlacementMap(array $raw): array
    {
        $map = [];
        foreach ($raw as $rank => $points) {
            $this->putPlacement($map, (int) $rank, $points);
        }

        return $map;
    }

    /**
     * @param  array<int, int>  $map
     */
    private function putPlacement(array &$map, int $rank, mixed $points): void
    {
        $rankCap = $this->values->limit('placement_ranks');
        if ($rank < 1 || $rank > $rankCap || ! is_numeric($points)) {
            return;
        }

        $map[$rank] = max(0, min($this->values->limit('max_placement_points'), (int) $points));
    }

    /**
     * @return array<int, int>
     */
    private function defaultPlacements(): array
    {
        $map = [];
        foreach ((array) config('tournament_copilot.default_placement_points', []) as $rank => $points) {
            $map[(int) $rank] = (int) $points;
        }

        return $map;
    }
}
