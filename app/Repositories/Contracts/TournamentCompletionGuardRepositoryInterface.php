<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

interface TournamentCompletionGuardRepositoryInterface
{
    /**
     * @return array{count: int, names: list<string>}
     */
    public function getIncompleteStagesForTournament(int $tournamentId, int $sampleLimit = 3): array;

    /**
     * @return array{count: int, names: list<string>}
     */
    public function getIncompleteRoundsForStage(int $stageId, int $sampleLimit = 3): array;

    /**
     * @return array{count: int, names: list<string>}
     */
    public function getIncompleteGroupsForRound(int $roundId, int $sampleLimit = 3): array;

    /**
     * @return array{count: int, names: list<string>}
     */
    public function getIncompleteMatchesForGroup(int $groupId, int $sampleLimit = 3): array;
}

