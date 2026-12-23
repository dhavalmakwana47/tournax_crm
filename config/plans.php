<?php

declare(strict_types=1);

use App\Enums\ScrimSeriesStatus;
use App\Enums\TournamentStatus;

return [
    'default_slug' => 'free-starter',

    'active_tournament_statuses' => [
        TournamentStatus::Draft->value,
        TournamentStatus::Published->value,
        TournamentStatus::Live->value,
    ],

    'active_scrim_series_statuses' => [
        ScrimSeriesStatus::Active->value,
        ScrimSeriesStatus::Paused->value,
    ],

    'tiers' => [
        'free-starter' => [
            'name'                       => 'Free Starter',
            'max_tournaments'            => 2,
            'max_teams'                  => 32,
            'max_stages_per_tournament'  => 1,
            'max_rounds_per_tournament'  => 2,
            'max_active_scrim_series'    => 1,
            'max_scrim_slot_days_ahead'  => 2,
            'allow_auto_generate'        => false,
            'allow_bulk_seeding'         => false,
            'allow_custom_point_system'  => false,
            'allow_live_scorer'          => false,
            'allow_white_label_obs'      => false,
        ],

        'pro-organizer' => [
            'name'                       => 'Pro Organizer',
            'max_tournaments'            => 10,
            'max_teams'                  => 512,
            'max_stages_per_tournament'  => 4,
            'max_rounds_per_tournament'  => 8,
            'max_active_scrim_series'    => 5,
            'max_scrim_slot_days_ahead'  => 14,
            'allow_auto_generate'        => true,
            'allow_bulk_seeding'         => true,
            'allow_custom_point_system'  => true,
            'allow_live_scorer'          => true,
            'allow_white_label_obs'      => false,
        ],

        'esports-suite' => [
            'name'                       => 'Esports Suite',
            'max_tournaments'            => null,
            'max_teams'                  => 10000,
            'max_stages_per_tournament'  => null,
            'max_rounds_per_tournament'  => null,
            'max_active_scrim_series'    => null,
            'max_scrim_slot_days_ahead'  => null,
            'allow_auto_generate'        => true,
            'allow_bulk_seeding'         => true,
            'allow_custom_point_system'  => true,
            'allow_live_scorer'          => true,
            'allow_white_label_obs'      => true,
        ],
    ],
];

