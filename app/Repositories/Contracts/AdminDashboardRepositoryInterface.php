<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use Illuminate\Database\Eloquent\Collection;

interface AdminDashboardRepositoryInterface
{
    /**
     * @return array<string, mixed>
     */
    public function getUserMetrics(): array;

    /**
     * @return array<string, int>
     */
    public function getDailyUserSignups(int $days): array;

    /**
     * @return array<string, int>
     */
    public function getDailyTournamentCreations(int $days): array;

    /**
     * @return array<string, int>
     */
    public function getDailyParticipationRequests(int $days): array;

    /**
     * @return array<string, mixed>
     */
    public function getTournamentAndMatchMetrics(): array;

    /**
     * @return array<string, mixed>
     */
    public function getEditorialAndSupportMetrics(): array;

    /**
     * @return array<string, mixed>
     */
    public function getSystemTelemetry(): array;

    public function getRolesWithPermissionCounts(): Collection;
}

