<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Donation Configuration
    |--------------------------------------------------------------------------
    |
    | Preset contribution tiers, allowed amount bounds, and currency settings
    | for public community donations via Razorpay.
    |
    */

    'currency' => 'INR',

    'min_amount' => (int) env('DONATION_MIN_AMOUNT', 1),

    'max_amount' => (int) env('DONATION_MAX_AMOUNT', 1000),

    'presets' => [
        [
            'amount' => 49,
            'label' => 'Mini Boost',
            'tagline' => 'Small community boost to help cover match room bandwidth',
        ],
        [
            'amount' => 99,
            'label' => 'Squad Boost',
            'tagline' => 'Helps cover custom room lobbies & match hosting bandwidth',
        ],
        [
            'amount' => 199,
            'label' => 'Lobby Supporter',
            'tagline' => 'Powers live leaderboard sync & tournament brackets',
        ],
        [
            'amount' => 299,
            'label' => 'OCR Supporter',
            'tagline' => 'Supports OCR scoreboard scanning & proof storage',
        ],
        [
            'amount' => 499,
            'label' => 'Community Champion',
            'tagline' => 'Funds grassroots BGMI & Free Fire scrims infrastructure',
        ],
        [
            'amount' => 1000,
            'label' => 'Arena Patron',
            'tagline' => 'Sustains free grassroots tiers for college & community organizers',
        ],
    ],
];

