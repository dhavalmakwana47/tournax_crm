<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

final readonly class TournamentCopilotBlueprintDTO
{
    /**
     * @param  list<array<string, mixed>>  $stages
     * @param  array<string, mixed>|null  $pointSystem
     * @param  list<array<string, mixed>>  $teamsSeed
     */
    public function __construct(
        public array $stages,
        public ?array $pointSystem,
        public array $teamsSeed = [],
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public static function fromArray(array $data): self
    {
        $stages = is_array($data['stages_blueprint'] ?? null) ? array_values($data['stages_blueprint']) : [];
        $pointSystem = is_array($data['point_system'] ?? null) ? $data['point_system'] : null;
        $teamsSeed = is_array($data['teams_seed'] ?? null) ? array_values($data['teams_seed']) : [];

        return new self(stages: $stages, pointSystem: $pointSystem, teamsSeed: $teamsSeed);
    }

    /**
     * @return list<array{placement: int, placement_points: float}>
     */
    public function placementRules(): array
    {
        $map = is_array($this->pointSystem['placement_points'] ?? null)
            ? $this->pointSystem['placement_points']
            : [];

        $rules = [];
        foreach ($map as $rank => $points) {
            $placement = (int) $rank;
            if ($placement < 1 || $placement > 16 || ! is_numeric($points)) {
                continue;
            }

            $rules[] = [
                'placement' => $placement,
                'placement_points' => (float) max(0, (int) $points),
            ];
        }

        usort($rules, static fn (array $a, array $b): int => $a['placement'] <=> $b['placement']);

        return $rules;
    }
}
