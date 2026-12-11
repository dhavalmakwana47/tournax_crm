<?php

declare(strict_types=1);

namespace App\DTOs\Tournament;

final readonly class TournamentCopilotResultDTO
{
    /**
     * @param  array<string, mixed>  $tournament
     * @param  list<array<string, mixed>>  $stagesBlueprint
     * @param  array<string, mixed>  $pointSystem
     * @param  list<array<string, mixed>>  $teamsSeed
     * @param  list<string>  $warnings
     */
    public function __construct(
        public array $tournament,
        public array $stagesBlueprint,
        public array $pointSystem,
        public array $teamsSeed,
        public array $warnings,
        public string $keySource,
    ) {}

    public function withKeySource(string $keySource): self
    {
        return new self(
            tournament: $this->tournament,
            stagesBlueprint: $this->stagesBlueprint,
            pointSystem: $this->pointSystem,
            teamsSeed: $this->teamsSeed,
            warnings: $this->warnings,
            keySource: $keySource,
        );
    }

    /**
     * @param  array<string, mixed>  $tournament
     * @param  list<array<string, mixed>>  $stagesBlueprint
     * @param  array<string, mixed>  $pointSystem
     * @param  list<array<string, mixed>>  $teamsSeed
     * @param  list<string>  $extraWarnings
     */
    public function withClone(
        array $tournament,
        array $stagesBlueprint,
        array $pointSystem,
        array $teamsSeed,
        array $extraWarnings = [],
    ): self {
        $warnings = $this->warnings;
        foreach ($extraWarnings as $warning) {
            if ($warning !== '' && ! in_array($warning, $warnings, true)) {
                $warnings[] = $warning;
            }
        }

        return new self(
            tournament: $tournament,
            stagesBlueprint: $stagesBlueprint !== [] ? $stagesBlueprint : $this->stagesBlueprint,
            pointSystem: $pointSystem !== [] ? $pointSystem : $this->pointSystem,
            teamsSeed: $teamsSeed,
            warnings: array_slice($warnings, 0, 12),
            keySource: $this->keySource,
        );
    }
}
