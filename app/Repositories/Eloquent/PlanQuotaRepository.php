<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\PaymentProvider;
use App\Enums\SubscriptionStatus;
use App\Models\Round;
use App\Models\Stage;
use App\Models\SubscriptionPlan;
use App\Models\Tournament;
use App\Models\UserSubscription;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;

class PlanQuotaRepository implements PlanQuotaRepositoryInterface
{
    public function findActiveUserSubscription(int $userId): ?UserSubscription
    {
        $today = now()->toDateString();

        return UserSubscription::query()
            ->with('plan.features')
            ->where('user_id', $userId)
            ->where('status', 'active')
            ->whereHas('plan', fn ($q) => $q->where('is_active', true))
            ->where(function ($query) use ($today): void {
                $query->whereNull('end_date')
                    ->orWhereDate('end_date', '>=', $today);
            })
            ->latest('id')
            ->first();
    }

    public function findPlanBySlug(string $slug): ?SubscriptionPlan
    {
        return SubscriptionPlan::query()
            ->with('features')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->first();
    }

    public function ensureActiveFreeSubscription(int $userId, int $planId): UserSubscription
    {
        $existing = $this->findActiveUserSubscription($userId);
        if ($existing !== null) {
            return $existing;
        }

        return UserSubscription::create([
            'user_id'          => $userId,
            'plan_id'          => $planId,
            'status'           => SubscriptionStatus::Active->value,
            'start_date'       => now()->toDateString(),
            'end_date'         => null,
            'auto_renew'       => false,
            'payment_provider' => PaymentProvider::Free->value,
        ]);
    }

    public function countActiveTournamentsForOrganizer(int $organizerId, array $activeStatuses): int
    {
        return (int) Tournament::query()
            ->where('created_by', $organizerId)
            ->whereIn('status', $activeStatuses)
            ->count();
    }

    public function countStagesForTournament(int $tournamentId): int
    {
        return (int) Stage::query()
            ->where('tournament_id', $tournamentId)
            ->count();
    }

    public function countRoundsForTournament(int $tournamentId): int
    {
        return (int) Round::query()
            ->whereHas('stage', fn ($q) => $q->where('tournament_id', $tournamentId))
            ->count();
    }
}

