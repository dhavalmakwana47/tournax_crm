<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Enums\RoleEnum;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Models\UserSubscription;
use App\Enums\PaymentProvider;
use App\Enums\SubscriptionStatus;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class BackfillOrganizerFreePlan extends Command
{
    protected $signature   = 'subscriptions:backfill-free-plan';
    protected $description = 'Assign the free plan to organizers who have no subscription yet.';

    public function handle(): int
    {
        $freePlan = SubscriptionPlan::where('slug', config('plans.default_slug', 'free-starter'))
            ->where('is_active', true)
            ->first();

        if ($freePlan === null) {
            $this->error('Free plan not found. Run db:seed --class=SubscriptionPlanSeeder first.');
            return self::FAILURE;
        }

        $organizers = User::role(RoleEnum::Organizer->value)
            ->whereDoesntHave('subscriptions')
            ->get(['id', 'email']);

        if ($organizers->isEmpty()) {
            $this->info('All organizers already have a subscription.');
            return self::SUCCESS;
        }

        $this->info("Backfilling {$organizers->count()} organizer(s)...");

        DB::transaction(function () use ($organizers, $freePlan): void {
            $now  = now()->toDateString();
            $rows = $organizers->map(fn (User $u) => [
                'user_id'          => $u->id,
                'plan_id'          => $freePlan->id,
                'status'           => SubscriptionStatus::Active->value,
                'start_date'       => $now,
                'end_date'         => null,
                'auto_renew'       => false,
                'payment_provider' => PaymentProvider::Free->value,
                'created_at'       => now(),
                'updated_at'       => now(),
            ])->toArray();

            UserSubscription::insert($rows);
        });

        $this->info('Done.');

        return self::SUCCESS;
    }
}
