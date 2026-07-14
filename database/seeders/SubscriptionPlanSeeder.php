<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // 1. Create standard features
        $featureBranding = SubscriptionFeature::firstOrCreate([
            'name' => 'Custom Branding',
        ], [
            'description' => 'Remove TournaX logos and configure custom color branding.',
        ]);

        $featureFormats = SubscriptionFeature::firstOrCreate([
            'name' => 'All Bracket Formats',
        ], [
            'description' => 'Access to Swiss, Round Robin, and Double Elimination formats.',
        ]);

        $featureSupport = SubscriptionFeature::firstOrCreate([
            'name' => 'Priority Support',
        ], [
            'description' => 'Priority ticket response times and premium Discord channel access.',
        ]);

        $featureTeams = SubscriptionFeature::firstOrCreate([
            'name' => 'Unlimited Teams',
        ], [
            'description' => 'Host tournaments with up to 512 teams and rosters.',
        ]);

        // 2. Create standard plans
        // Free Starter
        $freePlan = SubscriptionPlan::firstOrCreate([
            'slug' => 'free-starter',
        ], [
            'name' => 'Free Starter',
            'price' => 0.00,
            'currency' => 'USD',
            'billing_cycle' => 'month',
            'is_active' => true,
            'max_teams' => 8,
            'max_tournaments' => 2,
            'description' => 'Perfect for small local matches and casual community play.',
        ]);

        // Pro Organizer
        $proPlan = SubscriptionPlan::firstOrCreate([
            'slug' => 'pro-organizer',
        ], [
            'name' => 'Pro Organizer',
            'price' => 19.00,
            'currency' => 'USD',
            'billing_cycle' => 'month',
            'is_active' => true,
            'max_teams' => 64,
            'max_tournaments' => 10,
            'description' => 'Ideal for regular community event managers.',
        ]);

        // Esports Suite
        $esportsPlan = SubscriptionPlan::firstOrCreate([
            'slug' => 'esports-suite',
        ], [
            'name' => 'Esports Suite',
            'price' => 49.00,
            'currency' => 'USD',
            'billing_cycle' => 'month',
            'is_active' => true,
            'max_teams' => 512,
            'max_tournaments' => 999,
            'description' => 'For professional leagues and enterprise operators.',
        ]);

        // 3. Sync features & quotas as pivot values
        $freePlan->features()->sync([
            $featureBranding->id => ['value' => 'No'],
            $featureFormats->id  => ['value' => 'Single Elimination Only'],
            $featureSupport->id  => ['value' => 'Community Forum'],
        ]);

        $proPlan->features()->sync([
            $featureBranding->id => ['value' => 'No'],
            $featureFormats->id  => ['value' => 'All Formats'],
            $featureSupport->id  => ['value' => 'Email Support'],
        ]);

        $esportsPlan->features()->sync([
            $featureBranding->id => ['value' => 'Yes'],
            $featureFormats->id  => ['value' => 'All Formats'],
            $featureSupport->id  => ['value' => 'Priority Support (Under 4h)'],
            $featureTeams->id    => ['value' => 'Unlimited'],
        ]);
    }
}
