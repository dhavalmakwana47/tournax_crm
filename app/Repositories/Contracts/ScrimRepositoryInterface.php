<?php

declare(strict_types=1);

namespace App\Repositories\Contracts;

use App\Enums\ScrimSeriesStatus;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;

interface ScrimRepositoryInterface
{
    public function findById(int $seriesId): ScrimSeries;

    public function findSessionWithSeries(int $sessionId): ScrimSession;

    public function lockSessionForImport(int $sessionId): ScrimSession;

    /**
     * @return list<string> Lowercase registered team names in non-cancelled bookings for this session.
     */
    public function getRegisteredTeamNamesInSession(int $sessionId): array;

    /**
     * @return list<string> Lowercase game UIDs used by players in non-cancelled bookings for this session.
     */
    public function getRegisteredGameUidsInSession(int $sessionId): array;

    /**
     * @return Collection<int, ScrimBooking>
     */
    public function getSessionBookingsWithPlayers(int $sessionId): Collection;

    public function nextAvailableSlotNumber(int $sessionId): int;

    public function createConfirmedBooking(
        int $sessionId,
        int $teamId,
        int $organizerId,
        int $slotNumber,
        string $referenceCode
    ): ScrimBooking;

    /**
     * @return Collection<int, ScrimSeries>
     */
    public function getPublicForSitemap(): Collection;

    /**
     * @return Collection<int, ScrimSeries>
     */
    public function getRecentPublicShowcase(int $limit): Collection;

    /**
     * @return SupportCollection<int, object>
     */
    public function getCumulativeStandings(int $seriesId, ?string $fromDate = null, ?string $toDate = null): SupportCollection;

    public function adminDatatableQuery(?string $status = null, ?int $gameId = null): Builder;

    /**
     * @return array{all: int, draft: int, active: int, paused: int, closed: int}
     */
    public function countAllGroupedByStatus(): array;

    public function updateStatus(ScrimSeries $series, ScrimSeriesStatus $status): ScrimSeries;

    public function delete(ScrimSeries $series): bool;
}

