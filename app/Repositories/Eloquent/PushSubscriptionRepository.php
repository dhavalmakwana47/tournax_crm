<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\DTOs\Player\StorePushSubscriptionDTO;
use App\Models\PushSubscription;
use App\Repositories\Contracts\PushSubscriptionRepositoryInterface;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Carbon;

class PushSubscriptionRepository implements PushSubscriptionRepositoryInterface
{
    public function upsertForUser(int $userId, StorePushSubscriptionDTO $dto): PushSubscription
    {
        return PushSubscription::query()->updateOrCreate(
            ['endpoint_hash' => hash('sha256', $dto->endpoint)],
            [
                'user_id'          => $userId,
                'endpoint'         => $dto->endpoint,
                'public_key'       => $dto->publicKey,
                'auth_token'       => $dto->authToken,
                'content_encoding' => $dto->contentEncoding,
                'user_agent'       => $dto->userAgent,
                'last_used_at'     => Carbon::now(),
            ],
        );
    }

    public function deleteByEndpointForUser(int $userId, string $endpoint): int
    {
        return PushSubscription::query()
            ->where('user_id', $userId)
            ->where('endpoint_hash', hash('sha256', $endpoint))
            ->delete();
    }

    public function deleteByEndpoints(array $endpoints): int
    {
        if ($endpoints === []) {
            return 0;
        }

        $hashes = array_map(
            static fn (string $endpoint): string => hash('sha256', $endpoint),
            $endpoints,
        );

        return PushSubscription::query()
            ->whereIn('endpoint_hash', $hashes)
            ->delete();
    }

    public function getForUser(int $userId): Collection
    {
        return PushSubscription::query()
            ->where('user_id', $userId)
            ->get();
    }

    public function touchLastUsed(array $endpoints): void
    {
        if ($endpoints === []) {
            return;
        }

        $hashes = array_map(
            static fn (string $endpoint): string => hash('sha256', $endpoint),
            $endpoints,
        );

        PushSubscription::query()
            ->whereIn('endpoint_hash', $hashes)
            ->update(['last_used_at' => Carbon::now()]);
    }

    public function countForUser(int $userId): int
    {
        return PushSubscription::query()
            ->where('user_id', $userId)
            ->count();
    }
}

