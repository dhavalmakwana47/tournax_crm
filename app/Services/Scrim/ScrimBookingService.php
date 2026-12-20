<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\Enums\NotificationType;
use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Models\Player;
use App\Models\ScrimBooking;
use App\Models\ScrimSession;
use App\Models\Team;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ScrimBookingService
{
    public function __construct(
        private readonly PlayerNotificationService $notifications,
        private readonly ScrimSessionMatchService $matchService,
        private readonly TeamRepositoryInterface $teamRepository,
    ) {}

    /**
     * Organizer manual registration — create a new squad (optionally with players) or attach an existing team as confirmed.
     *
     * @param  array{
     *     name?: string,
     *     short_name?: ?string,
     *     country?: ?string,
     *     team_id?: ?int,
     *     players?: array<int, array{name?: string, game_uid?: ?string, role?: ?string, country?: ?string, user_id?: ?int}>
     * }  $payload
     */
    public function registerManually(int $sessionId, int $organizerId, array $payload): ScrimBooking
    {
        return DB::transaction(function () use ($sessionId, $organizerId, $payload): ScrimBooking {
            /** @var ScrimSession $session */
            $session = ScrimSession::with(['series', 'slotTemplate', 'matches.teams'])
                ->lockForUpdate()
                ->findOrFail($sessionId);

            if ((int) $session->series->created_by !== $organizerId) {
                throw new ScrimException('Unauthorized.', 403);
            }

            if (in_array($session->status, [ScrimSessionStatus::Completed, ScrimSessionStatus::Cancelled], true)) {
                throw new ScrimException('Cannot register teams on a completed or cancelled session.');
            }

            if ($session->series->status === ScrimSeriesStatus::Closed) {
                throw new ScrimException('This scrim series is closed.');
            }

            $this->assertCapacity($session);

            $teamId = isset($payload['team_id']) && $payload['team_id'] !== null && $payload['team_id'] !== ''
                ? (int) $payload['team_id']
                : null;

            if ($teamId) {
                $team = Team::findOrFail($teamId);
            } else {
                $name = trim((string) ($payload['name'] ?? ''));
                if ($name === '') {
                    throw new ScrimException('Team name is required.');
                }

                $duplicate = ScrimBooking::query()
                    ->where('scrim_session_id', $session->id)
                    ->whereHas('team', fn ($q) => $q->whereRaw('LOWER(name) = ?', [mb_strtolower($name)]))
                    ->whereNotIn('status', [ScrimBookingStatus::Cancelled->value, ScrimBookingStatus::Rejected->value])
                    ->exists();

                if ($duplicate) {
                    throw new ScrimException('A team with this name is already registered for this session.');
                }

                $players = array_values(array_filter(
                    (array) ($payload['players'] ?? []),
                    static fn ($row): bool => is_array($row) && trim((string) ($row['name'] ?? '')) !== '',
                ));

                $maxPlayers = max(1, (int) $session->series->max_players_per_team);
                if (count($players) > $maxPlayers) {
                    throw ValidationException::withMessages([
                        'players' => "Roster exceeds the maximum {$maxPlayers} players allowed per team.",
                    ]);
                }

                if ($players !== []) {
                    $this->assertUniquePlayersOnSession((int) $session->id, $players);
                }

                $team = $this->teamRepository->create(CreateTeamDTO::fromArray([
                    'name' => $name,
                    'short_name' => $payload['short_name'] ?? null,
                    'country' => $payload['country'] ?? null,
                ], $organizerId));

                foreach (array_slice($players, 0, $maxPlayers) as $playerData) {
                    $this->teamRepository->addPlayer(
                        CreatePlayerDTO::fromArray($playerData, (int) $team->id, $organizerId),
                    );
                }
            }

            $existing = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('team_id', $team->id)
                ->first();

            if ($existing !== null) {
                if ($existing->status === ScrimBookingStatus::Confirmed) {
                    throw new ScrimException('This team is already confirmed for this session.');
                }

                $existing->update([
                    'reference_code' => $existing->reference_code ?: $this->generateReferenceCode(),
                    'status' => ScrimBookingStatus::Confirmed,
                    'rejection_reason' => null,
                    'booked_by' => $organizerId,
                    'reviewed_by' => $organizerId,
                    'reviewed_at' => now(),
                ]);
                $booking = $existing->fresh(['team', 'session.series']);
            } else {
                $booking = ScrimBooking::create([
                    'reference_code' => $this->generateReferenceCode(),
                    'scrim_session_id' => $session->id,
                    'team_id' => $team->id,
                    'booked_by' => $organizerId,
                    'status' => ScrimBookingStatus::Confirmed,
                    'reviewed_by' => $organizerId,
                    'reviewed_at' => now(),
                ])->fresh(['team', 'session.series']);
            }

            $booking = $this->matchService->assignNextBookingSlot($booking);

            if (in_array($session->status, [ScrimSessionStatus::Locked, ScrimSessionStatus::Live], true)
                && $session->matches()->exists()) {
                $this->matchService->attachTeamToSessionMatches(
                    $session->fresh(['matches.teams']),
                    (int) $team->id,
                    $booking->slot !== null ? (int) $booking->slot : null,
                );
            }

            $this->notifyBookingConfirmed($booking);

            return $booking;
        });
    }

    /**
     * Player/public participation — create a squad (with roster) if needed, then book into an open session.
     *
     * @param  array{
     *     name?: string,
     *     short_name?: ?string,
     *     country?: ?string,
     *     team_id?: ?int,
     *     players?: array<int, array{user_id?: ?int, name?: string, game_uid?: string, role?: string, country?: ?string}>
     * }  $payload
     */
    public function registerPlayer(int $sessionId, int $userId, array $payload): ScrimBooking
    {
        return DB::transaction(function () use ($sessionId, $userId, $payload): ScrimBooking {
            /** @var ScrimSession $session */
            $session = ScrimSession::with('series')->findOrFail($sessionId);
            $series = $session->series;

            $teamId = isset($payload['team_id']) && $payload['team_id'] !== null && $payload['team_id'] !== ''
                ? (int) $payload['team_id']
                : null;

            if ($teamId) {
                $team = Team::with('players')->findOrFail($teamId);
                $this->assertUserCanBookTeam($team, $userId);

                $rosterPlayers = $team->players->map(static fn (Player $player): array => [
                    'user_id' => $player->user_id,
                    'name' => $player->name,
                    'game_uid' => $player->game_uid,
                ])->all();

                $this->assertUniquePlayersOnSession((int) $session->id, $rosterPlayers, (int) $team->id);
            } else {
                $name = trim((string) ($payload['name'] ?? ''));
                if ($name === '') {
                    throw new ScrimException('Team name is required.');
                }

                $players = array_values(array_filter(
                    (array) ($payload['players'] ?? []),
                    static fn ($row): bool => is_array($row) && trim((string) ($row['name'] ?? '')) !== '',
                ));

                $maxPlayers = max(1, (int) $series->max_players_per_team);
                if ($players === []) {
                    throw ValidationException::withMessages([
                        'players' => 'Please add at least one player to your roster.',
                    ]);
                }
                if (count($players) > $maxPlayers) {
                    throw ValidationException::withMessages([
                        'players' => "Roster exceeds the maximum {$maxPlayers} players allowed per team.",
                    ]);
                }

                $this->assertUniquePlayersOnSession((int) $session->id, $players);

                $team = $this->teamRepository->create(CreateTeamDTO::fromArray([
                    'name' => $name,
                    'short_name' => $payload['short_name'] ?? null,
                    'country' => $payload['country'] ?? null,
                ], $userId));

                foreach (array_slice($players, 0, $maxPlayers) as $playerData) {
                    $this->teamRepository->addPlayer(
                        CreatePlayerDTO::fromArray($playerData, (int) $team->id, $userId),
                    );
                }
            }

            return $this->book($sessionId, (int) $team->id, $userId);
        });
    }

    /**
     * Player / Game UID uniqueness is per session only — the same squad can book other sessions.
     *
     * @param  array<int, array{user_id?: ?int, name?: string, game_uid?: string, role?: string}>  $players
     */
    private function assertUniquePlayersOnSession(int $sessionId, array $players, ?int $excludeTeamId = null): void
    {
        $seenUids = [];
        $seenUserIds = [];

        foreach ($players as $index => $player) {
            $gameUid = trim((string) ($player['game_uid'] ?? ''));
            if ($gameUid !== '') {
                $uidKey = mb_strtolower($gameUid);
                if (isset($seenUids[$uidKey])) {
                    throw ValidationException::withMessages([
                        "players.{$index}.game_uid" => "Duplicate Game UID '{$gameUid}' inside your roster.",
                    ]);
                }
                $seenUids[$uidKey] = true;

                $uidTaken = Player::query()
                    ->whereNotNull('game_uid')
                    ->whereRaw('LOWER(game_uid) = ?', [$uidKey])
                    ->when($excludeTeamId !== null, static fn ($q) => $q->where('team_id', '!=', $excludeTeamId))
                    ->whereIn('team_id', function ($sub) use ($sessionId): void {
                        $sub->select('team_id')
                            ->from('scrim_bookings')
                            ->where('scrim_session_id', $sessionId)
                            ->whereNotIn('status', [
                                ScrimBookingStatus::Cancelled->value,
                                ScrimBookingStatus::Rejected->value,
                            ]);
                    })
                    ->exists();

                if ($uidTaken) {
                    throw ValidationException::withMessages([
                        "players.{$index}.game_uid" => 'This Game UID is already used by another squad in this slot.',
                    ]);
                }
            }

            $linkedUserId = isset($player['user_id']) && $player['user_id'] !== null && $player['user_id'] !== ''
                ? (int) $player['user_id']
                : null;

            if ($linkedUserId !== null) {
                if (isset($seenUserIds[$linkedUserId])) {
                    throw ValidationException::withMessages([
                        "players.{$index}.name" => 'Duplicate player: the same registered user appears more than once in your roster.',
                    ]);
                }
                $seenUserIds[$linkedUserId] = true;

                $userTaken = Player::query()
                    ->where('user_id', $linkedUserId)
                    ->when($excludeTeamId !== null, static fn ($q) => $q->where('team_id', '!=', $excludeTeamId))
                    ->whereIn('team_id', function ($sub) use ($sessionId): void {
                        $sub->select('team_id')
                            ->from('scrim_bookings')
                            ->where('scrim_session_id', $sessionId)
                            ->whereNotIn('status', [
                                ScrimBookingStatus::Cancelled->value,
                                ScrimBookingStatus::Rejected->value,
                            ]);
                    })
                    ->exists();

                if ($userTaken) {
                    throw ValidationException::withMessages([
                        "players.{$index}.name" => $index === 0
                            ? 'Your account is already on another squad for this slot. Unlink Player #1 or pick a different slot.'
                            : 'This registered account is already on another squad for this slot.',
                    ]);
                }
            }
        }
    }

    public function book(int $sessionId, int $teamId, int $userId): ScrimBooking
    {
        return DB::transaction(function () use ($sessionId, $teamId, $userId): ScrimBooking {
            /** @var ScrimSession $session */
            $session = ScrimSession::with(['series', 'slotTemplate', 'bookings'])
                ->lockForUpdate()
                ->findOrFail($sessionId);

            $this->assertSessionBookable($session);

            $team = Team::findOrFail($teamId);
            $this->assertUserCanBookTeam($team, $userId);

            $existing = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('team_id', $team->id)
                ->first();

            if ($existing !== null) {
                if (in_array($existing->status, [ScrimBookingStatus::Cancelled, ScrimBookingStatus::Rejected], true)) {
                    // Full slots cannot be re-booked (pending or confirmed).
                    $this->assertHasOpenRegistrationSpot($session, (int) $existing->id);

                    $status = $session->series->auto_confirm_bookings
                        ? ScrimBookingStatus::Confirmed
                        : ScrimBookingStatus::Pending;

                    $existing->update([
                        'reference_code' => $existing->reference_code ?: $this->generateReferenceCode(),
                        'status' => $status,
                        'booked_by' => $userId,
                        'rejection_reason' => null,
                        'reviewed_by' => $status === ScrimBookingStatus::Confirmed ? $userId : null,
                        'reviewed_at' => $status === ScrimBookingStatus::Confirmed ? now() : null,
                    ]);

                    $fresh = $existing->fresh(['team', 'session.slotTemplate', 'session.series']);
                    if ($status === ScrimBookingStatus::Confirmed) {
                        $fresh = $this->matchService->assignNextBookingSlot($fresh);
                    }

                    return $fresh->fresh(['team', 'session.slotTemplate', 'session.series']);
                }

                throw new ScrimException('This team is already booked for this slot.');
            }

            // Block new registrations once confirmed + pending fill capacity.
            $this->assertHasOpenRegistrationSpot($session);

            $autoConfirm = (bool) $session->series->auto_confirm_bookings;
            $status = $autoConfirm
                ? ScrimBookingStatus::Confirmed
                : ScrimBookingStatus::Pending;

            $booking = ScrimBooking::create([
                'reference_code' => $this->generateReferenceCode(),
                'scrim_session_id' => $session->id,
                'team_id' => $team->id,
                'booked_by' => $userId,
                'status' => $status,
                'reviewed_by' => $status === ScrimBookingStatus::Confirmed ? $userId : null,
                'reviewed_at' => $status === ScrimBookingStatus::Confirmed ? now() : null,
            ]);

            if ($status === ScrimBookingStatus::Confirmed) {
                $booking = $this->matchService->assignNextBookingSlot($booking);
                if (in_array($session->status, [ScrimSessionStatus::Locked, ScrimSessionStatus::Live], true)
                    && $session->matches()->exists()) {
                    $this->matchService->attachTeamToSessionMatches(
                        $session->fresh(['matches.teams']),
                        (int) $team->id,
                        $booking->slot !== null ? (int) $booking->slot : null,
                    );
                }
                $this->notifyBookingConfirmed($booking->fresh(['team', 'session.series']));
            }

            return $booking->fresh(['team', 'session.slotTemplate', 'session.series']);
        });
    }

    public function approve(ScrimBooking $booking, int $reviewerId): ScrimBooking
    {
        return DB::transaction(function () use ($booking, $reviewerId): ScrimBooking {
            $booking = ScrimBooking::with(['session.series', 'session.slotTemplate', 'team'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if ($booking->status === ScrimBookingStatus::Confirmed) {
                return $this->matchService->assignNextBookingSlot($booking)->fresh(['team', 'session.series', 'booker']);
            }

            if (! in_array($booking->status, [ScrimBookingStatus::Pending, ScrimBookingStatus::Waitlisted], true)) {
                throw new ScrimException('Only pending or waitlisted bookings can be approved.');
            }

            $session = $booking->session()->lockForUpdate()->first();
            if (! $session || ! in_array($session->status, [
                ScrimSessionStatus::Open,
                ScrimSessionStatus::Locked,
                ScrimSessionStatus::Live,
            ], true)) {
                throw new ScrimException('This session is no longer accepting confirmations.');
            }

            $this->assertCapacity($session);

            $booking->update([
                'status' => ScrimBookingStatus::Confirmed,
                'rejection_reason' => null,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
            ]);

            $booking = $this->matchService->assignNextBookingSlot($booking->fresh());

            if (in_array($session->status, [ScrimSessionStatus::Locked, ScrimSessionStatus::Live], true)
                && $session->matches()->exists()) {
                $this->matchService->attachTeamToSessionMatches(
                    $session->fresh(['matches.teams']),
                    (int) $booking->team_id,
                    $booking->slot !== null ? (int) $booking->slot : null,
                );
            }

            $fresh = $booking->fresh(['team', 'session.series', 'booker']);
            $this->notifyBookingConfirmed($fresh);

            return $fresh;
        });
    }

    public function reject(ScrimBooking $booking, int $reviewerId, ?string $reason = null): ScrimBooking
    {
        return DB::transaction(function () use ($booking, $reviewerId, $reason): ScrimBooking {
            $booking = ScrimBooking::with(['session.series', 'team', 'booker'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($booking->status, [ScrimBookingStatus::Pending, ScrimBookingStatus::Waitlisted, ScrimBookingStatus::Confirmed], true)) {
                throw new ScrimException('This booking cannot be rejected.');
            }

            $session = $booking->session;
            if ($session && in_array($session->status, [ScrimSessionStatus::Live, ScrimSessionStatus::Completed], true)) {
                throw new ScrimException('Cannot reject bookings on a live or completed session.');
            }

            $wasConfirmed = $booking->status === ScrimBookingStatus::Confirmed;
            $teamId = (int) $booking->team_id;

            $booking->update([
                'status' => ScrimBookingStatus::Rejected,
                'rejection_reason' => $reason,
                'reviewed_by' => $reviewerId,
                'reviewed_at' => now(),
                'slot' => null,
            ]);

            if ($wasConfirmed && $session !== null) {
                $this->matchService->detachTeamFromSessionMatches($session, $teamId);
                $this->promoteNextWaitlisted($session->fresh(['series', 'slotTemplate', 'matches.teams']) ?? $session);
            }

            $fresh = $booking->fresh(['team', 'session.series', 'booker']);
            $this->notifyBookingRejected($fresh);

            return $fresh;
        });
    }

    public function cancel(ScrimBooking $booking, int $userId): ScrimBooking
    {
        return DB::transaction(function () use ($booking, $userId): ScrimBooking {
            $booking = ScrimBooking::with(['session', 'team'])
                ->lockForUpdate()
                ->findOrFail($booking->id);

            if (! in_array($booking->status, [ScrimBookingStatus::Pending, ScrimBookingStatus::Confirmed, ScrimBookingStatus::Waitlisted], true)) {
                throw new ScrimException('This booking cannot be cancelled.');
            }

            $session = $booking->session;
            if ($session && in_array($session->status, [ScrimSessionStatus::Live, ScrimSessionStatus::Completed], true)) {
                throw new ScrimException('Cannot cancel after the session has started.');
            }

            $wasConfirmed = $booking->status === ScrimBookingStatus::Confirmed;
            $teamId = (int) $booking->team_id;

            $booking->update([
                'status' => ScrimBookingStatus::Cancelled,
                'reviewed_by' => $userId,
                'reviewed_at' => now(),
                'slot' => null,
            ]);

            if ($wasConfirmed && $session !== null) {
                $this->matchService->detachTeamFromSessionMatches($session, $teamId);
                $this->promoteNextWaitlisted($session->fresh(['series', 'slotTemplate', 'matches.teams']) ?? $session);
            }

            return $booking->fresh(['team', 'session']);
        });
    }

    /**
     * When a confirmed spot frees, auto-confirm the oldest waitlisted booking (if any).
     */
    private function promoteNextWaitlisted(ScrimSession $session): void
    {
        $session->loadMissing(['series', 'slotTemplate', 'matches.teams']);

        if (! in_array($session->status, [
            ScrimSessionStatus::Open,
            ScrimSessionStatus::Locked,
            ScrimSessionStatus::Live,
        ], true)) {
            return;
        }

        try {
            $this->assertCapacity($session);
        } catch (ScrimException) {
            return;
        }

        /** @var ScrimBooking|null $next */
        $next = ScrimBooking::query()
            ->where('scrim_session_id', $session->id)
            ->where('status', ScrimBookingStatus::Waitlisted)
            ->orderBy('created_at')
            ->lockForUpdate()
            ->first();

        if ($next === null) {
            return;
        }

        $next->update([
            'status' => ScrimBookingStatus::Confirmed,
            'rejection_reason' => null,
            'reviewed_at' => now(),
        ]);

        $next = $this->matchService->assignNextBookingSlot($next->fresh());

        if (in_array($session->status, [ScrimSessionStatus::Locked, ScrimSessionStatus::Live], true)
            && $session->matches()->exists()) {
            $this->matchService->attachTeamToSessionMatches(
                $session->fresh(['matches.teams']) ?? $session,
                (int) $next->team_id,
                $next->slot !== null ? (int) $next->slot : null,
            );
        }

        $this->notifyBookingConfirmed($next->fresh(['team', 'session.series']));
    }

    /**
     * @return Collection<int, ScrimBooking>
     */
    public function listForSession(int $sessionId): Collection
    {
        return ScrimBooking::with(['team', 'booker:id,name,username,email'])
            ->where('scrim_session_id', $sessionId)
            ->orderByRaw("CASE status
                WHEN 'pending' THEN 1
                WHEN 'waitlisted' THEN 2
                WHEN 'confirmed' THEN 3
                WHEN 'rejected' THEN 4
                WHEN 'cancelled' THEN 5
                ELSE 6 END")
            ->orderBy('created_at')
            ->get();
    }

    private function assertSessionBookable(ScrimSession $session): void
    {
        if ($session->series->status !== ScrimSeriesStatus::Active) {
            throw new ScrimException('This scrim series is not accepting bookings.');
        }

        if ($session->status !== ScrimSessionStatus::Open) {
            throw new ScrimException('This slot is locked or closed for booking.');
        }

        $now = now();
        if ($session->booking_opens_at && $now->lt($session->booking_opens_at)) {
            throw new ScrimException('Booking has not opened yet for this slot.');
        }

        if ($session->booking_closes_at && $now->gt($session->booking_closes_at)) {
            throw new ScrimException('Booking window has closed for this slot.');
        }
    }

    private function sessionCapacity(ScrimSession $session): int
    {
        $session->loadMissing('slotTemplate', 'series');

        return $session->slotTemplate?->resolvedCapacity()
            ?? (int) $session->series->max_teams_per_slot;
    }

    /**
     * Confirmed teams occupy capacity. Used when approving / promoting into a confirmed seat.
     */
    private function assertCapacity(ScrimSession $session): void
    {
        $confirmed = ScrimBooking::query()
            ->where('scrim_session_id', $session->id)
            ->where('status', ScrimBookingStatus::Confirmed)
            ->count();

        if ($confirmed >= $this->sessionCapacity($session)) {
            throw new ScrimException('All slots already booked. Please reject the request.');
        }
    }

    /**
     * New registrations count confirmed + pending against capacity so full slots cannot take more requests.
     */
    private function assertHasOpenRegistrationSpot(ScrimSession $session, ?int $excludeBookingId = null): void
    {
        $occupied = ScrimBooking::query()
            ->where('scrim_session_id', $session->id)
            ->whereIn('status', [
                ScrimBookingStatus::Confirmed->value,
                ScrimBookingStatus::Pending->value,
            ])
            ->when(
                $excludeBookingId !== null,
                static fn ($q) => $q->where('id', '!=', $excludeBookingId),
            )
            ->count();

        if ($occupied >= $this->sessionCapacity($session)) {
            throw new ScrimException('All slots already booked.');
        }
    }

    private function assertUserCanBookTeam(Team $team, int $userId): void
    {
        if ((int) $team->owner_id === $userId || (int) $team->created_by === $userId) {
            return;
        }

        $isPlayer = $team->players()->where('user_id', $userId)->exists();
        if (! $isPlayer) {
            throw new ScrimException('You can only book teams you own or play for.', 403);
        }
    }

    /**
     * @return array{found: bool, query: string, booking: ?array<string, mixed>}
     */
    public function lookupStatus(int $seriesId, string $referenceCode): array
    {
        $normalizedCode = strtoupper(trim($referenceCode));

        /** @var ScrimBooking|null $booking */
        $booking = ScrimBooking::query()
            ->with(['team.players', 'session.slotTemplate', 'session.series'])
            ->whereRaw('UPPER(reference_code) = ?', [$normalizedCode])
            ->whereHas('session', fn ($q) => $q->where('scrim_series_id', $seriesId))
            ->first();

        if ($booking === null) {
            return [
                'found' => false,
                'query' => $normalizedCode,
                'booking' => null,
            ];
        }

        $status = $booking->status instanceof \BackedEnum
            ? $booking->status->value
            : (string) $booking->status;

        return [
            'found' => true,
            'query' => $normalizedCode,
            'booking' => [
                'reference_code' => $booking->reference_code ?? $normalizedCode,
                'team_name' => $booking->team?->name,
                'short_name' => $booking->team?->short_name,
                'player_count' => $booking->team?->players?->count() ?? 0,
                'status' => $status,
                'rejection_reason' => $booking->rejection_reason,
                'session_label' => $booking->session?->slotTemplate?->displayLabel()
                    ?? \App\Support\TimeDisplay::time($booking->session?->starts_at),
                'session_date' => $booking->session?->session_date?->toDateString(),
                'submitted_at' => $booking->created_at?->toISOString(),
                'reviewed_at' => $booking->reviewed_at?->toISOString(),
            ],
        ];
    }

    private function generateReferenceCode(): string
    {
        $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
        $maxIndex = strlen($alphabet) - 1;

        do {
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, $maxIndex)];
            }
            $code = 'SX-'.$suffix;
        } while (ScrimBooking::query()->where('reference_code', $code)->exists());

        return $code;
    }

    private function notifyBookingConfirmed(ScrimBooking $booking): void
    {
        $userIds = array_filter([(int) $booking->booked_by, (int) ($booking->team?->owner_id ?? 0)]);
        $seriesName = $booking->session?->series?->name ?? 'Scrim';
        $teamName = $booking->team?->name ?? 'Team';
        $ref = $booking->reference_code ? " Ref: {$booking->reference_code}." : '';

        $this->notifications->dispatchToUsers(
            $userIds,
            NotificationType::TeamApproved,
            'Scrim booking confirmed',
            "{$teamName} is confirmed for {$seriesName}.{$ref}",
            actionUrl: $this->playerBookingUrl($booking),
            teamId: (int) $booking->team_id,
        );
    }

    private function notifyBookingWaitlisted(ScrimBooking $booking): void
    {
        $userIds = array_filter([(int) $booking->booked_by, (int) ($booking->team?->owner_id ?? 0)]);
        $seriesName = $booking->session?->series?->name ?? 'Scrim';
        $teamName = $booking->team?->name ?? 'Team';
        $ref = $booking->reference_code ? " Ref: {$booking->reference_code}." : '';

        $this->notifications->dispatchToUsers(
            $userIds,
            NotificationType::TeamApproved,
            'Scrim booking waitlisted',
            "{$teamName} is on the waitlist for {$seriesName}.{$ref} You will be promoted if a spot opens.",
            actionUrl: $this->playerBookingUrl($booking),
            teamId: (int) $booking->team_id,
        );
    }

    private function notifyBookingRejected(ScrimBooking $booking): void
    {
        $userIds = array_filter([(int) $booking->booked_by, (int) ($booking->team?->owner_id ?? 0)]);
        $seriesName = $booking->session?->series?->name ?? 'Scrim';
        $teamName = $booking->team?->name ?? 'Team';
        $reason = $booking->rejection_reason ? " Reason: {$booking->rejection_reason}" : '';
        $ref = $booking->reference_code ? " Ref: {$booking->reference_code}." : '';

        $this->notifications->dispatchToUsers(
            $userIds,
            NotificationType::TeamRejected,
            'Scrim booking rejected',
            "{$teamName} was not confirmed for {$seriesName}.{$ref}{$reason}",
            actionUrl: $this->playerBookingUrl($booking),
            teamId: (int) $booking->team_id,
        );
    }

    private function playerBookingUrl(ScrimBooking $booking): string
    {
        $ref = $booking->reference_code
            ? '&ref='.urlencode((string) $booking->reference_code)
            : '';

        return '/player/requests?type=scrims&status=pending'.$ref;
    }
}
