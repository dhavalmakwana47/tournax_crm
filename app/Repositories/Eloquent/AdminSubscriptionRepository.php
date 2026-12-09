<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Admin\AdminSubscriptionFilterDTO;
use App\Enums\PaymentProvider;
use App\Enums\SubscriptionStatus;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\AdminSubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AdminSubscriptionRepository implements AdminSubscriptionRepositoryInterface
{
    public function datatableQuery(AdminSubscriptionFilterDTO $filters): Builder
    {
        return UserSubscription::query()
            ->select('user_subscriptions.*')
            ->with([
                'user:id,name,email',
                'user.organization:id,user_id,name',
                'plan:id,name,slug,price,one_time_price,currency,billing_cycle',
            ])
            ->when(
                $filters->status !== null,
                fn (Builder $q) => $q->where('user_subscriptions.status', $filters->status),
            )
            ->when(
                $filters->planId !== null,
                fn (Builder $q) => $q->where('user_subscriptions.plan_id', $filters->planId),
            )
            ->when(
                $filters->paymentProvider !== null,
                fn (Builder $q) => $q->where('user_subscriptions.payment_provider', $filters->paymentProvider),
            )
            ->when(
                $filters->paymentType !== null,
                fn (Builder $q) => $q->where('user_subscriptions.payment_type', $filters->paymentType),
            );
    }

    public function countAllGroupedByStatus(): array
    {
        $counts = UserSubscription::query()
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->toBase()
            ->pluck('aggregate', 'status');

        $active    = (int) ($counts[SubscriptionStatus::Active->value] ?? 0);
        $pending   = (int) ($counts[SubscriptionStatus::Pending->value] ?? 0);
        $expired   = (int) ($counts[SubscriptionStatus::Expired->value] ?? 0);
        $cancelled = (int) ($counts[SubscriptionStatus::Cancelled->value] ?? 0);

        return [
            'all'                              => $active + $pending + $expired + $cancelled,
            SubscriptionStatus::Active->value    => $active,
            SubscriptionStatus::Pending->value   => $pending,
            SubscriptionStatus::Expired->value   => $expired,
            SubscriptionStatus::Cancelled->value => $cancelled,
        ];
    }

    public function getPaidSummary(): array
    {
        $razorpayTotal = UserSubscription::query()
            ->where('payment_provider', PaymentProvider::Razorpay->value)
            ->count();

        $paidActive = UserSubscription::query()
            ->where('payment_provider', PaymentProvider::Razorpay->value)
            ->where('status', SubscriptionStatus::Active->value)
            ->count();

        return [
            'paid_active'    => $paidActive,
            'razorpay_total' => $razorpayTotal,
        ];
    }

    public function findById(int $subscriptionId): UserSubscription
    {
        return UserSubscription::with(['user.organization', 'plan'])->findOrFail($subscriptionId);
    }

    public function updateStatus(UserSubscription $subscription, SubscriptionStatus $status): UserSubscription
    {
        $subscription->update([
            'status' => $status->value,
        ]);

        return $subscription->fresh(['user.organization', 'plan']);
    }

    public function searchUsersForAssignment(?string $query = null, int $limit = 50): Collection
    {
        $trimmed = trim((string) $query);

        return User::query()
            ->select(['id', 'name', 'email'])
            ->with(['organization:id,user_id,name', 'roles:id,name'])
            ->when($trimmed !== '', static function (Builder $q) use ($trimmed): void {
                $q->where(static function (Builder $sub) use ($trimmed): void {
                    $sub->where('name', 'like', "%{$trimmed}%")
                        ->orWhere('email', 'like', "%{$trimmed}%")
                        ->orWhereHas('organization', static fn (Builder $o) => $o->where('name', 'like', "%{$trimmed}%"));
                });
            })
            ->orderByDesc('id')
            ->limit($limit)
            ->get();
    }

    public function createCustomPlan(array $planData, array $featurePivot): SubscriptionPlan
    {
        $slugBase = Str::slug((string) $planData['name']) ?: 'custom-plan';
        $plan     = SubscriptionPlan::create([
            'name'            => $planData['name'],
            'slug'            => 'custom-' . substr($slugBase, 0, 75) . '-' . Str::lower(Str::random(6)),
            'price'           => $planData['price'],
            'currency'        => $planData['currency'],
            'billing_cycle'   => 'custom',
            'is_active'       => true,
            'is_custom'       => true,
            'max_teams'       => $planData['max_teams'],
            'max_tournaments' => $planData['max_tournaments'],
            'description'     => $planData['description'],
        ]);

        if ($featurePivot !== []) {
            $plan->features()->sync($featurePivot);
        }

        return $plan->fresh('features');
    }

    public function assignToUser(array $subscriptionData, bool $cancelPreviousActive): UserSubscription
    {
        return DB::transaction(static function () use ($subscriptionData, $cancelPreviousActive): UserSubscription {
            if ($cancelPreviousActive && ($subscriptionData['status'] ?? '') === SubscriptionStatus::Active->value) {
                UserSubscription::query()
                    ->where('user_id', $subscriptionData['user_id'])
                    ->where('status', SubscriptionStatus::Active->value)
                    ->update(['status' => SubscriptionStatus::Cancelled->value]);
            }

            $subscription = UserSubscription::create($subscriptionData);

            return $subscription->fresh(['user.organization', 'plan']);
        });
    }
}

