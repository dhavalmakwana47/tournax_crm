<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\DTOs\CreatePlayerDTO;
use App\Enums\ScrimBookingStatus;
use App\Exceptions\ScrimException;
use App\Models\Player;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Repositories\Contracts\TeamRepositoryInterface;

final class ScrimRosterService
{
    public function __construct(
        private readonly TeamRepositoryInterface $teamRepository,
    ) {}

    /**
     * @param  array<string, mixed>  $data
     */
    public function addPlayer(int $seriesId, int $teamId, int $organizerId, array $data): Player
    {
        $series = $this->assertSeriesOwned($seriesId, $organizerId);
        $this->assertTeamOnSeries($series, $teamId);

        $maxPlayers = max(1, (int) $series->max_players_per_team);
        if ($this->teamRepository->playerCount($teamId) >= $maxPlayers) {
            throw new ScrimException("Squad already has the maximum {$maxPlayers} players allowed.");
        }

        $gameUid = isset($data['game_uid']) ? trim((string) $data['game_uid']) : '';
        if ($gameUid !== '') {
            $this->assertUniqueGameUidOnSeries($series, $gameUid, null, $teamId);
        }

        return $this->teamRepository->addPlayer(
            CreatePlayerDTO::fromArray($data, $teamId, $organizerId),
        );
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function updatePlayer(int $seriesId, int $playerId, int $organizerId, array $data): Player
    {
        $series = $this->assertSeriesOwned($seriesId, $organizerId);
        $player = $this->teamRepository->findPlayer($playerId);
        $this->assertTeamOnSeries($series, (int) $player->team_id);

        $payload = [
            'name' => $data['name'] ?? $player->name,
            'game_uid' => array_key_exists('game_uid', $data) ? $data['game_uid'] : $player->game_uid,
            'role' => array_key_exists('role', $data) ? $data['role'] : $player->role,
            'country' => array_key_exists('country', $data) ? $data['country'] : $player->country,
        ];

        if (array_key_exists('user_id', $data)) {
            $payload['user_id'] = $data['user_id'] !== null && $data['user_id'] !== ''
                ? (int) $data['user_id']
                : null;
        }

        $gameUid = isset($payload['game_uid']) ? trim((string) $payload['game_uid']) : '';
        if ($gameUid !== '') {
            $this->assertUniqueGameUidOnSeries($series, $gameUid, (int) $player->id, (int) $player->team_id);
        }

        return $this->teamRepository->updatePlayer($player, $payload);
    }

    public function removePlayer(int $seriesId, int $playerId, int $organizerId): void
    {
        $series = $this->assertSeriesOwned($seriesId, $organizerId);
        $player = $this->teamRepository->findPlayer($playerId);
        $this->assertTeamOnSeries($series, (int) $player->team_id);

        $this->teamRepository->deletePlayer($player);
    }

    private function assertSeriesOwned(int $seriesId, int $organizerId): ScrimSeries
    {
        $series = ScrimSeries::findOrFail($seriesId);
        if ((int) $series->created_by !== $organizerId) {
            throw new ScrimException('Unauthorized.', 403);
        }

        return $series;
    }

    private function assertTeamOnSeries(ScrimSeries $series, int $teamId): void
    {
        $exists = ScrimBooking::query()
            ->where('team_id', $teamId)
            ->whereNotIn('status', [ScrimBookingStatus::Cancelled->value, ScrimBookingStatus::Rejected->value])
            ->whereHas('session', fn ($q) => $q->where('scrim_series_id', $series->id))
            ->exists();

        if (! $exists) {
            throw new ScrimException('This team is not registered on this scrim series.', 403);
        }
    }

    /**
     * Game UID must be unique among other squads booked into the same session(s) as this team.
     * The same UID may appear in other sessions of the series.
     */
    private function assertUniqueGameUidOnSeries(ScrimSeries $series, string $gameUid, ?int $ignorePlayerId = null, ?int $teamId = null): void
    {
        $sessionIds = ScrimBooking::query()
            ->whereNotIn('status', [ScrimBookingStatus::Cancelled->value, ScrimBookingStatus::Rejected->value])
            ->whereHas('session', fn ($q) => $q->where('scrim_series_id', $series->id))
            ->when($teamId !== null, fn ($q) => $q->where('team_id', $teamId))
            ->pluck('scrim_session_id');

        if ($sessionIds->isEmpty()) {
            return;
        }

        $exists = Player::query()
            ->whereNotNull('game_uid')
            ->whereRaw('LOWER(game_uid) = ?', [mb_strtolower(trim($gameUid))])
            ->when($ignorePlayerId, fn ($q) => $q->where('id', '!=', $ignorePlayerId))
            ->when($teamId !== null, fn ($q) => $q->where('team_id', '!=', $teamId))
            ->whereIn('team_id', function ($sub) use ($sessionIds): void {
                $sub->select('team_id')
                    ->from('scrim_bookings')
                    ->whereIn('scrim_session_id', $sessionIds)
                    ->whereNotIn('status', [
                        ScrimBookingStatus::Cancelled->value,
                        ScrimBookingStatus::Rejected->value,
                    ]);
            })
            ->exists();

        if ($exists) {
            throw new ScrimException('This Game UID is already used by another squad in the same session.');
        }
    }
}
