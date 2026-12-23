<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class SubscriptionPlanSeeder extends Seeder
{
    /**
     * Replace legacy subscription plan descriptions/features with current TournaX organizer tiers.
     */
    public function run(): void
    {
        DB::transaction(function (): void {
            $featureDefinitions = [
                'Max Stages Per Tournament' => [
                    'description' => 'Maximum competition stages allowed inside each tournament.',
                ],
                'Max Rounds Per Tournament' => [
                    'description' => 'Maximum total rounds allowed across stages in each tournament.',
                ],
                'Max Active Scrim Series' => [
                    'description' => 'Maximum active or paused scrim series allowed at once.',
                ],
                'Max Scrim Slot Days Ahead' => [
                    'description' => 'Maximum upcoming days ahead organizers can generate or schedule scrim slots.',
                ],
                'Auto-Generate Groups & Matches' => [
                    'description' => '1-click sequential lobby creation and bulk match schedule generator.',
                ],
                'Bulk Seeding & Auto-Distribute' => [
                    'description' => 'Bulk assign squads into lobbies and auto-distribute unassigned rosters evenly.',
                ],
                'Custom Point Systems' => [
                    'description' => 'Configure custom placement matrices and kill multipliers per round or lobby.',
                ],
                'Live Scorer & OBS Overlay' => [
                    'description' => 'Real-time kill/alive match operator controls and live OBS broadcast URLs.',
                ],
                'White-Label OBS Overlay' => [
                    'description' => 'Clean broadcast overlay without TournaX branding.',
                ],
            ];

            $featuresByName = [];
            foreach ($featureDefinitions as $name => $attributes) {
                $featuresByName[$name] = SubscriptionFeature::updateOrCreate(
                    ['name' => $name],
                    $attributes,
                );
            }

            $freePlan = SubscriptionPlan::updateOrCreate(
                ['slug' => 'free-starter'],
                [
                    'name'            => 'Free Starter',
                    'price'           => 0.00,
                    'currency'        => 'USD',
                    'billing_cycle'   => 'forever',
                    'is_active'       => true,
                    'max_teams'       => 32,
                    'max_tournaments' => 2,
                    'description'     => 'Run up to 2 active scrims or single-lobby tournaments with up to 32 teams, 1 stage, 2 rounds, and manual result entry. Player Portal stays 100% free.',
                ],
            );

            $proPlan = SubscriptionPlan::updateOrCreate(
                ['slug' => 'pro-organizer'],
                [
                    'name'            => 'Pro Organizer',
                    'price'           => 19.00,
                    'currency'        => 'USD',
                    'billing_cycle'   => 'monthly',
                    'is_active'       => true,
                    'max_teams'       => 512,
                    'max_tournaments' => 10,
                    'description'     => 'Host up to 10 concurrent tournaments and 512 teams/event with 4 stages, 8 rounds, 1-click Auto-Generate, Auto-Distribute seeding, custom scoring, and Live Scorer + OBS overlay.',
                ],
            );

            $esportsPlan = SubscriptionPlan::updateOrCreate(
                ['slug' => 'esports-suite'],
                [
                    'name'            => 'Esports Suite',
                    'price'           => 49.00,
                    'currency'        => 'USD',
                    'billing_cycle'   => 'monthly',
                    'is_active'       => true,
                    'max_teams'       => 10000,
                    'max_tournaments' => null,
                    'description'     => 'Full scale for major qualifiers up to 10,000 teams per tournament, unlimited active events, unlimited stages & rounds, and white-label OBS broadcast overlays.',
                ],
            );

            $freePlan->features()->sync([
                $featuresByName['Max Stages Per Tournament']->id      => ['value' => '1 Stage'],
                $featuresByName['Max Rounds Per Tournament']->id      => ['value' => '2 Rounds'],
                $featuresByName['Max Active Scrim Series']->id        => ['value' => '1 Series'],
                $featuresByName['Max Scrim Slot Days Ahead']->id      => ['value' => '2 Days'],
                $featuresByName['Auto-Generate Groups & Matches']->id => ['value' => 'No'],
                $featuresByName['Bulk Seeding & Auto-Distribute']->id => ['value' => 'No'],
                $featuresByName['Custom Point Systems']->id           => ['value' => 'No'],
                $featuresByName['Live Scorer & OBS Overlay']->id      => ['value' => 'No'],
                $featuresByName['White-Label OBS Overlay']->id        => ['value' => 'No'],
            ]);

            $proPlan->features()->sync([
                $featuresByName['Max Stages Per Tournament']->id      => ['value' => '4 Stages'],
                $featuresByName['Max Rounds Per Tournament']->id      => ['value' => '8 Rounds'],
                $featuresByName['Max Active Scrim Series']->id        => ['value' => '5 Series'],
                $featuresByName['Max Scrim Slot Days Ahead']->id      => ['value' => '14 Days'],
                $featuresByName['Auto-Generate Groups & Matches']->id => ['value' => 'Yes'],
                $featuresByName['Bulk Seeding & Auto-Distribute']->id => ['value' => 'Yes'],
                $featuresByName['Custom Point Systems']->id           => ['value' => 'Yes'],
                $featuresByName['Live Scorer & OBS Overlay']->id      => ['value' => 'Yes'],
                $featuresByName['White-Label OBS Overlay']->id        => ['value' => 'No'],
            ]);

            $esportsPlan->features()->sync([
                $featuresByName['Max Stages Per Tournament']->id      => ['value' => 'Unlimited'],
                $featuresByName['Max Rounds Per Tournament']->id      => ['value' => 'Unlimited'],
                $featuresByName['Max Active Scrim Series']->id        => ['value' => 'Unlimited'],
                $featuresByName['Max Scrim Slot Days Ahead']->id      => ['value' => 'Unlimited'],
                $featuresByName['Auto-Generate Groups & Matches']->id => ['value' => 'Yes'],
                $featuresByName['Bulk Seeding & Auto-Distribute']->id => ['value' => 'Yes'],
                $featuresByName['Custom Point Systems']->id           => ['value' => 'Yes'],
                $featuresByName['Live Scorer & OBS Overlay']->id      => ['value' => 'Yes'],
                $featuresByName['White-Label OBS Overlay']->id        => ['value' => 'Yes'],
            ]);

            // Remove scrapped legacy features that no longer match current plan configuration
            SubscriptionFeature::query()
                ->whereNotIn('name', array_keys($featureDefinitions))
                ->delete();
        });
    }
}
