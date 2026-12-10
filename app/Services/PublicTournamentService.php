<?php

declare(strict_types=1);

namespace App\Services;

use App\DTOs\Public\PublicTournamentFilterDTO;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\Tournament;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Pagination\LengthAwarePaginator;

class PublicTournamentService
{
    public function __construct(
        private readonly TournamentRepositoryInterface $tournamentRepository,
        private readonly GameRepositoryInterface $gameRepository,
    ) {}

    /**
     * @return array<string>
     */
    public function allowedStatuses(): array
    {
        return [
            TournamentStatus::Published->value,
            TournamentStatus::Live->value,
            TournamentStatus::Completed->value,
        ];
    }

    /**
     * @return array{
     *     tournaments: LengthAwarePaginator,
     *     counts: array<string, int>,
     *     games: Collection
     * }
     */
    public function getShowcaseData(PublicTournamentFilterDTO $filter): array
    {
        $allowedStatuses = $this->allowedStatuses();
        $selectedStatus = $filter->status === PublicTournamentFilterDTO::STATUS_ALL
            ? null
            : $filter->status;

        return [
            'tournaments' => $this->tournamentRepository->paginatePublicShowcase(
                perPage: $filter->perPage,
                allowedStatuses: $allowedStatuses,
                status: $selectedStatus,
                search: $filter->search,
                gameId: $filter->gameId,
            ),
            'counts' => $this->tournamentRepository->countPublicByStatus($allowedStatuses),
            'games'  => $this->gameRepository->allActive(),
        ];
    }

    public function getPublicDetailsBySlug(string $slug): Tournament
    {
        return $this->tournamentRepository->findPublicShowcaseBySlug(
            slug: $slug,
            allowedStatuses: $this->allowedStatuses(),
        );
    }

    public function findActiveGameBySlug(string $slug): Game
    {
        return $this->gameRepository->findActiveBySlug($slug);
    }
}

