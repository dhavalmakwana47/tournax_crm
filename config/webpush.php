<?php

declare(strict_types=1);

return [
    'vapid' => [
        'subject'     => env('VAPID_SUBJECT', env('APP_URL', 'mailto:admin@tournax.local')),
        'public_key'  => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
    ],

    'ttl'           => (int) env('WEBPUSH_TTL', 2419200),
    'urgency'       => env('WEBPUSH_URGENCY', 'high'),
    'queue_enabled' => (bool) env('WEBPUSH_QUEUE', false),
];

