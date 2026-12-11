<?php

declare(strict_types=1);

return [
    'temperature' => 0.2,

    /** Client / UX timeout for AI generate (seconds). Clone path bypasses Gemini. */
    'request_timeout' => (int) env('TOURNAMENT_COPILOT_TIMEOUT', 25),

    'limits' => [
        'name' => 100,
        'description' => 1500,
        'rules' => 4000,
        'min_teams' => 2,
        'min_players_per_team' => 1,
        'max_players_per_team' => 6,
        'max_groups' => 32,
        'max_matches_per_group' => 12,
        'placement_ranks' => 16,
        'max_placement_points' => 1000,
        'max_kill_point' => 100,
        'max_warnings' => 12,
        'warning_length' => 240,
        'max_stages_fallback' => 6,
        'max_rounds_per_stage' => 8,
        'team_name' => 40,
        'team_short_name' => 6,
        'player_name' => 20,
        'group_name' => 40,
        'max_seed_teams_fallback' => 128,
    ],

    'default_placement_points' => [
        1 => 10, 2 => 6, 3 => 5, 4 => 4, 5 => 3, 6 => 2, 7 => 1, 8 => 1,
        9 => 0, 10 => 0, 11 => 0, 12 => 0, 13 => 0, 14 => 0, 15 => 0, 16 => 0,
    ],

    'schedule' => [
        'lead_days' => 3,
        'duration_days' => 2,
        'start_hour' => 18,
        'end_hour' => 22,
        'registration_days' => 4,
        'registration_hour' => 10,
        'close_before_hours' => 2,
    ],
];
