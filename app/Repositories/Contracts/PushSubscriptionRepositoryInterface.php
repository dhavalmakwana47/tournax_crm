<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\DTOs\Player\StorePushSubscriptionDTO;
use App\Models\PushSubscription;
use Illuminate\Database\Eloquent\Collection;

interface PushSubscriptionRepositoryInterface
{
    public function upsertForUser(int $userId, StorePushSubscriptionDTO $dto): PushSubscription;

    public function deleteByEndpointForUser(int $userId, string $endpoint): int;

    /**
     * @param  array<int, string>  $endpoints
     */
    public function deleteByEndpoints(array $endpoints): int;

    /**
     * @return Collection<int, PushSubscription>
     */
    public function getForUser(int $userId): Collection;

    /**
     * @param  array<int, string>  $endpoints
     */
    public function touchLastUsed(array $endpoints): void;

    public function countForUser(int $userId): int;
}

