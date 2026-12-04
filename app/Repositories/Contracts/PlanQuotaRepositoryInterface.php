<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\SubscriptionPlan;
use App\Models\UserSubscription;

interface PlanQuotaRepositoryInterface
{
    public function findActiveUserSubscription(int $userId): ?UserSubscription;

    public function findPlanBySlug(string $slug): ?SubscriptionPlan;

    public function ensureActiveFreeSubscription(int $userId, int $planId): UserSubscription;

    /**
     * @param array<int, string> $activeStatuses
     */
    public function countActiveTournamentsForOrganizer(int $organizerId, array $activeStatuses): int;

    public function countStagesForTournament(int $tournamentId): int;

    public function countRoundsForTournament(int $tournamentId): int;
}

