<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Models\GameMatch;
use App\Models\Notification;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;

interface NotificationRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $attributes
     */
    public function create(array $attributes): Notification;

    public function getForUser(int $userId, int $limit = 15): Collection;

    public function paginateForUser(int $userId, int $perPage = 10): LengthAwarePaginator;

    public function countUnreadForUser(int $userId): int;

    public function markAsRead(int $userId, int $notificationId): void;

    public function markAllAsRead(int $userId): void;

    /**
     * @return array<int, int>
     */
    public function resolveUserIdsForTeams(array $teamIds, ?int $tournamentId = null): array;

    /**
     * @return array<int, int>
     */
    public function resolveUserIdsForMatch(GameMatch $match, bool $checkedInOnly = false): array;
}

