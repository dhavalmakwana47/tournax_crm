<?php

declare(strict_types=1);

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('player.user.{id}', function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

