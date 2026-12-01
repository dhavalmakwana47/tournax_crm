<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Models\GameMatch;
use App\Models\Organization;
use App\Models\Tournament;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;

final readonly class OrganizerDashboardService
{
    private const RECENT_TOURNAMENTS_LIMIT = 5;
    private const PENDING_REQUESTS_LIMIT = 5;
    private const ACTIONABLE_MATCHES_LIMIT = 5;
    private const OPEN_REGISTRATION_LIMIT = 4;

    public function __construct(
        private TournamentRepositoryInterface $tournamentRepository,
        private TeamRepositoryInterface $teamRepository,
        private MatchRepositoryInterface $matchRepository,
        private TournamentParticipationRepositoryInterface $participationRepository,
        private OrganizationRepositoryInterface $organizationRepository,
        private TournamentRegistrationService $registrationService,
    ) {}

    /**
     * Build the scoped organizer dashboard overview from real database records.
     *
     * @return array<string, mixed>
     */
    public function getOverview(int $organizerId): array
    {
        $recentTournaments = $this->tournamentRepository->paginateByUser(
            $organizerId,
            self::RECENT_TOURNAMENTS_LIMIT,
            null,
            ['settings', 'game', 'stages'],
        );

        $tournamentsByStatus = $this->tournamentRepository->countByUserGroupedByStatus($organizerId);
        $matchCounts = $this->matchRepository->countByOrganizerGroupedByStatus($organizerId);
        $totalEnrolledTeams = $this->teamRepository->countTournamentTeamsByOrganizer($organizerId);
        $pendingRequestsCount = $this->participationRepository->countPendingByOrganizer($organizerId);
        $pendingRequests = $this->participationRepository->getPendingByOrganizer($organizerId, self::PENDING_REQUESTS_LIMIT);
        $actionableMatches = $this->formatActionableMatches(
            $this->matchRepository->getActionableByOrganizer($organizerId, self::ACTIONABLE_MATCHES_LIMIT),
        );
        $openRegistrations = $this->buildOpenRegistrations($organizerId);

        return [
            'tournaments'                 => $recentTournaments,
            'pendingRequests'             => $pendingRequests,
            'actionableMatches'           => $actionableMatches,
            'openRegistrationTournaments' => $openRegistrations['items'],
            'organizationSummary'         => $this->buildOrganizationSummary($organizerId),
            'stats'                       => $this->buildStatsPayload(
                $tournamentsByStatus,
                $matchCounts,
                $totalEnrolledTeams,
                $pendingRequestsCount,
                $openRegistrations['count'],
            ),
        ];
    }

    /**
     * @param array<string, int> $tournamentsByStatus
     * @param array<string, int> $matchCounts
     * @return array<string, mixed>
     */
    private function buildStatsPayload(
        array $tournamentsByStatus,
        array $matchCounts,
        int $totalEnrolledTeams,
        int $pendingRequestsCount,
        int $openRegistrationsCount,
    ): array {
        $liveCount = (int) ($tournamentsByStatus[TournamentStatus::Live->value] ?? 0);
        $publishedCount = (int) ($tournamentsByStatus[TournamentStatus::Published->value] ?? 0);
        $draftCount = (int) ($tournamentsByStatus[TournamentStatus::Draft->value] ?? 0);
        $completedCount = (int) ($tournamentsByStatus[TournamentStatus::Completed->value] ?? 0);

        $liveMatches = (int) ($matchCounts[MatchStatus::Live->value] ?? 0);
        $scheduledMatches = (int) ($matchCounts[MatchStatus::Scheduled->value] ?? 0);
        $completedMatches = (int) ($matchCounts[MatchStatus::Completed->value] ?? 0);

        return [
            'totalTournaments'       => $liveCount + $publishedCount + $draftCount + $completedCount,
            'activeTournaments'      => $liveCount + $publishedCount,
            'byStatus'               => [
                TournamentStatus::Draft->value     => $draftCount,
                TournamentStatus::Published->value => $publishedCount,
                TournamentStatus::Live->value      => $liveCount,
                TournamentStatus::Completed->value => $completedCount,
            ],
            'totalEnrolledTeams'     => $totalEnrolledTeams,
            'pendingRequestsCount'   => $pendingRequestsCount,
            'openRegistrationsCount' => $openRegistrationsCount,
            'matchStats'             => [
                'live'      => $liveMatches,
                'scheduled' => $scheduledMatches,
                'completed' => $completedMatches,
                'total'     => $liveMatches + $scheduledMatches + $completedMatches,
            ],
        ];
    }

    /**
     * @return array{count: int, items: array<int, array<string, mixed>>}
     */
    private function buildOpenRegistrations(int $organizerId): array
    {
        $tournaments = $this->tournamentRepository->getByUserWithRegistrationMeta($organizerId);
        $openItems = [];

        foreach ($tournaments as $tournament) {
            if (! $tournament instanceof Tournament) {
                continue;
            }

            $summary = $this->registrationService->registrationSummary($tournament);

            if (! ($summary['is_open'] ?? false)) {
                continue;
            }

            $openItems[] = [
                'id'                  => $tournament->id,
                'name'                => $tournament->name,
                'slug'                => $tournament->slug,
                'joined_teams_count'  => $summary['joined_teams_count'],
                'max_teams'           => $summary['max_teams'],
                'remaining_slots'     => $summary['remaining_slots'],
                'registration_end'    => $summary['registration_end'],
                'public_register_url' => $summary['public_register_url'],
            ];
        }

        return [
            'count' => count($openItems),
            'items' => array_slice($openItems, 0, self::OPEN_REGISTRATION_LIMIT),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function formatActionableMatches(Collection $matches): array
    {
        return $matches
            ->map(function (GameMatch $match): ?array {
                $group = $match->group;
                $round = $group?->round;
                $stage = $round?->stage;
                $tournament = $stage?->tournament;

                if (! $tournament) {
                    return null;
                }

                return [
                    'id'              => $match->id,
                    'match_number'    => $match->match_number,
                    'name'            => $match->name ?: ('Match #' . $match->match_number),
                    'map'             => $match->map,
                    'status'          => $match->status instanceof MatchStatus ? $match->status->value : (string) $match->status,
                    'scheduled_at'    => $match->scheduled_at?->toISOString(),
                    'teams_count'     => (int) ($match->teams_count ?? 0),
                    'tournament_id'   => $tournament->id,
                    'tournament_name' => $tournament->name,
                    'stage_name'      => $stage?->name,
                    'round_name'      => $round?->name,
                    'group_name'      => $group?->name,
                    'live_url'        => '/organizer/matches/' . $match->id . '/live',
                    'workspace_url'   => '/organizer/tournaments/' . $tournament->id,
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * @return array<string, mixed>
     */
    private function buildOrganizationSummary(int $organizerId): array
    {
        $organization = $this->organizationRepository->findByUserId($organizerId);

        if (! $organization instanceof Organization) {
            return [
                'configured'        => false,
                'name'              => null,
                'logoUrl'           => null,
                'hasLogo'           => false,
                'hasContactEmail'   => false,
                'hasBio'            => false,
                'linksCount'        => 0,
                'completionPercent' => 0,
            ];
        }

        $hasName = trim((string) $organization->name) !== '';
        $hasLogo = is_string($organization->logo_path) && $organization->logo_path !== '';
        $hasContactEmail = trim((string) $organization->contact_email) !== '';
        $hasBio = trim(strip_tags((string) $organization->description)) !== '';
        $linksCount = $organization->relationLoaded('links') ? $organization->links->count() : 0;

        $completedSteps = ($hasName ? 1 : 0)
            + ($hasLogo ? 1 : 0)
            + ($hasContactEmail ? 1 : 0)
            + ($hasBio ? 1 : 0);

        return [
            'configured'        => true,
            'name'              => $organization->name,
            'logoUrl'           => $organization->logoPublicUrl(),
            'hasLogo'           => $hasLogo,
            'hasContactEmail'   => $hasContactEmail,
            'hasBio'            => $hasBio,
            'linksCount'        => $linksCount,
            'completionPercent' => (int) round(($completedSteps / 4) * 100),
        ];
    }
}

