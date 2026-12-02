<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\Contracts\AdminDashboardRepositoryInterface;
use Carbon\CarbonImmutable;

final readonly class AdminDashboardService
{
    private const TREND_DAYS = 14;

    public function __construct(
        private AdminDashboardRepositoryInterface $dashboardRepository,
    ) {}

    /**
     * Build the aggregated admin analytics dataset from repositories.
     *
     * @return array<string, mixed>
     */
    public function getOverview(): array
    {
        $users = $this->dashboardRepository->getUserMetrics();
        $tournaments = $this->dashboardRepository->getTournamentAndMatchMetrics();
        $editorialAndSupport = $this->dashboardRepository->getEditorialAndSupportMetrics();
        $telemetry = $this->dashboardRepository->getSystemTelemetry();
        $roles = $this->dashboardRepository->getRolesWithPermissionCounts();

        $users['verificationRate'] = $this->percentage($users['verified'], $users['total']);

        $requests = $tournaments['participationRequests'];
        $reviewedRequests = ($requests['approved'] ?? 0) + ($requests['rejected'] ?? 0);
        $tournaments['participationRequests']['approvalRate'] = $this->percentage(
            $requests['approved'] ?? 0,
            $reviewedRequests,
        );

        $matches = $tournaments['matches'];
        $tournaments['matches']['completionRate'] = $this->percentage(
            $matches['completed'] ?? 0,
            $matches['total'] ?? 0,
        );

        return [
            'users'       => $users,
            'tournaments' => $tournaments,
            'blog'        => $editorialAndSupport['blog'],
            'support'     => $editorialAndSupport['support'],
            'catalog'     => $editorialAndSupport['catalog'],
            'telemetry'   => $telemetry,
            'roles'       => $roles,
            'timeSeries'  => $this->buildTimeSeries(self::TREND_DAYS),
        ];
    }

    /**
     * @return array{labels: array<int, string>, signups: array<int, int>, tournaments: array<int, int>, requests: array<int, int>}
     */
    private function buildTimeSeries(int $days): array
    {
        $signupMap = $this->dashboardRepository->getDailyUserSignups($days);
        $tournamentMap = $this->dashboardRepository->getDailyTournamentCreations($days);
        $requestMap = $this->dashboardRepository->getDailyParticipationRequests($days);

        $labels = [];
        $signups = [];
        $tournaments = [];
        $requests = [];

        $start = CarbonImmutable::today()->subDays($days - 1);

        for ($i = 0; $i < $days; $i++) {
            $date = $start->addDays($i);
            $dateKey = $date->format('Y-m-d');

            $labels[] = $date->format('M j');
            $signups[] = (int) ($signupMap[$dateKey] ?? 0);
            $tournaments[] = (int) ($tournamentMap[$dateKey] ?? 0);
            $requests[] = (int) ($requestMap[$dateKey] ?? 0);
        }

        return [
            'labels'      => $labels,
            'signups'     => $signups,
            'tournaments' => $tournaments,
            'requests'    => $requests,
        ];
    }

    private function percentage(int $numerator, int $denominator): int
    {
        if ($denominator <= 0) {
            return 0;
        }

        return (int) min(100, round(($numerator / $denominator) * 100));
    }
}

