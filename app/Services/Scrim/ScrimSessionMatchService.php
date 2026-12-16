<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\Enums\MatchStatus;
use App\Enums\MatchTeamStatus;
use App\Enums\NotificationType;
use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSessionStatus;
use App\Exceptions\ScrimException;
use App\Models\GameMatch;
use App\Models\ScrimBooking;
use App\Models\ScrimSession;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Support\Facades\DB;

final class ScrimSessionMatchService
{
    public function __construct(
        private readonly PlayerNotificationService $notifications,
        private readonly ScrimResultService $resultService,
    ) {}

    /**
     * Lock session and create N shared match rows from series config.
     * Confirmed teams are attached when present; bookings can be added later.
     */
    public function lockAndCreateMatches(ScrimSession $session): ScrimSession
    {
        return DB::transaction(function () use ($session): ScrimSession {
            /** @var ScrimSession $session */
            $session = ScrimSession::with(['series', 'slotTemplate', 'matches'])
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($session->status === ScrimSessionStatus::Cancelled) {
                throw new ScrimException('Cancelled sessions cannot be locked.');
            }

            if ($session->status === ScrimSessionStatus::Completed) {
                throw new ScrimException('Completed sessions cannot be locked again.');
            }

            $confirmed = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('status', ScrimBookingStatus::Confirmed)
                ->orderByRaw('CASE WHEN slot IS NULL THEN 1 ELSE 0 END')
                ->orderBy('slot')
                ->orderBy('id')
                ->get();

            $this->ensureBookingSlots($confirmed);

            if ($session->matches->isEmpty()) {
                $matchCount = max(1, min(8, (int) $session->series->matches_per_session));
                $startsAt = $session->starts_at;

                for ($i = 1; $i <= $matchCount; $i++) {
                    $match = GameMatch::create([
                        'group_id' => null,
                        'scrim_session_id' => $session->id,
                        'match_number' => $i,
                        'name' => 'Match '.$i,
                        'map' => null,
                        'scheduled_at' => $startsAt,
                        'status' => MatchStatus::Scheduled,
                    ]);

                    foreach ($confirmed as $booking) {
                        $match->teams()->attach($booking->team_id, [
                            'slot' => max(1, (int) $booking->slot),
                            'lane' => null,
                            'status' => MatchTeamStatus::Confirmed->value,
                        ]);
                    }
                }
            } else {
                $this->syncConfirmedTeamsOntoMatches($session, $confirmed);
                $this->applyBookingSlotsToMatches($session, $confirmed);
            }

            if ($session->status === ScrimSessionStatus::Open) {
                $session->update(['status' => ScrimSessionStatus::Locked]);
            }

            return $session->fresh(['matches.teams', 'bookings.team', 'series', 'slotTemplate']);
        });
    }

    /**
     * Manually create a single match shell for a session (no auto-lock required).
     *
     * @param  array{match_number?: int, name?: ?string, map?: ?string, scheduled_at?: ?string}  $data
     */
    public function createManualMatch(ScrimSession $session, array $data = []): GameMatch
    {
        return DB::transaction(function () use ($session, $data): GameMatch {
            /** @var ScrimSession $session */
            $session = ScrimSession::with(['series', 'matches', 'slotTemplate'])
                ->lockForUpdate()
                ->findOrFail($session->id);

            if (in_array($session->status, [ScrimSessionStatus::Completed, ScrimSessionStatus::Cancelled], true)) {
                throw new ScrimException('Cannot add matches to a completed or cancelled session.');
            }

            $existingNumbers = $session->matches->pluck('match_number')->map(static fn ($n) => (int) $n)->all();
            $requestedNumber = isset($data['match_number']) ? (int) $data['match_number'] : null;

            if ($requestedNumber !== null && $requestedNumber > 0) {
                if (in_array($requestedNumber, $existingNumbers, true)) {
                    throw new ScrimException("Match #{$requestedNumber} already exists for this session.");
                }
                $matchNumber = $requestedNumber;
            } else {
                $matchNumber = empty($existingNumbers) ? 1 : (max($existingNumbers) + 1);
            }

            if ($matchNumber < 1 || $matchNumber > 99) {
                throw new ScrimException('Match number must be between 1 and 99.');
            }

            $name = trim((string) ($data['name'] ?? ''));
            if ($name === '') {
                $name = 'Match '.$matchNumber;
            }

            $scheduledAt = $data['scheduled_at'] ?? null;
            if (is_string($scheduledAt) && trim($scheduledAt) !== '') {
                $scheduledAt = $scheduledAt;
            } else {
                $scheduledAt = $session->starts_at;
            }

            $match = GameMatch::create([
                'group_id' => null,
                'scrim_session_id' => $session->id,
                'match_number' => $matchNumber,
                'name' => $name,
                'map' => isset($data['map']) && trim((string) $data['map']) !== ''
                    ? trim((string) $data['map'])
                    : null,
                'scheduled_at' => $scheduledAt,
                'status' => MatchStatus::Scheduled,
            ]);

            $confirmed = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('status', ScrimBookingStatus::Confirmed)
                ->orderByRaw('CASE WHEN slot IS NULL THEN 1 ELSE 0 END')
                ->orderBy('slot')
                ->orderBy('id')
                ->get();

            $this->ensureBookingSlots($confirmed);

            foreach ($confirmed as $booking) {
                $match->teams()->attach($booking->team_id, [
                    'slot' => max(1, (int) $booking->slot),
                    'lane' => null,
                    'status' => MatchTeamStatus::Confirmed->value,
                ]);
            }

            return $match->fresh(['teams']);
        });
    }

    /**
     * Fill match shells up to series matches_per_session (or a custom count) without locking.
     *
     * @return array{created: int}
     */
    public function createMatchShells(ScrimSession $session, ?int $count = null): array
    {
        /** @var ScrimSession $fresh */
        $fresh = ScrimSession::with(['series', 'matches'])->findOrFail($session->id);

        if (in_array($fresh->status, [ScrimSessionStatus::Completed, ScrimSessionStatus::Cancelled], true)) {
            throw new ScrimException('Cannot add matches to a completed or cancelled session.');
        }

        $target = $count ?? max(1, min(8, (int) $fresh->series->matches_per_session));
        $target = max(1, min(8, $target));
        $existing = $fresh->matches->count();
        $toCreate = max(0, $target - $existing);

        if ($toCreate === 0) {
            throw new ScrimException(
                "This session already has {$existing} match(es). Use Add Match to create a custom match."
            );
        }

        $created = 0;
        for ($i = 0; $i < $toCreate; $i++) {
            $this->createManualMatch($fresh, []);
            $created++;
            $fresh = $fresh->fresh(['series', 'matches', 'slotTemplate']) ?? $fresh;
        }

        return ['created' => $created];
    }

    public function deleteMatch(ScrimSession $session, GameMatch $match): void
    {
        if ((int) $match->scrim_session_id !== (int) $session->id) {
            throw new ScrimException('Match does not belong to this session.');
        }

        if (in_array($session->status, [ScrimSessionStatus::Completed, ScrimSessionStatus::Cancelled], true)) {
            throw new ScrimException('Cannot delete matches from a completed or cancelled session.');
        }

        if ($match->status === MatchStatus::Live) {
            throw new ScrimException('Cannot delete a live match. Mark it completed or cancelled first.');
        }

        if ($match->results()->exists()) {
            throw new ScrimException('Cannot delete a match that already has results. Reset results first.');
        }

        $match->teams()->detach();
        $match->delete();

        $this->resultService->rebuildStandingsForSession($session->fresh() ?? $session);
    }

    /**
     * Permanently delete a session slot (bookings, matches, standings cascade).
     * One-off inactive templates with no remaining sessions are cleaned up.
     */
    public function deleteSession(ScrimSession $session): void
    {
        DB::transaction(function () use ($session): void {
            /** @var ScrimSession $session */
            $session = ScrimSession::with(['matches', 'slotTemplate'])
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($session->status === ScrimSessionStatus::Completed) {
                throw new ScrimException('Cannot delete a completed session.');
            }

            if ($session->status === ScrimSessionStatus::Live) {
                throw new ScrimException('Cannot delete a live session. Finish or cancel matches first.');
            }

            $hasLiveMatch = $session->matches->contains(
                static fn (GameMatch $match): bool => $match->status === MatchStatus::Live,
            );
            if ($hasLiveMatch) {
                throw new ScrimException('Cannot delete this slot while a match is live.');
            }

            $hasResults = GameMatch::query()
                ->where('scrim_session_id', $session->id)
                ->whereHas('results')
                ->exists();
            if ($hasResults) {
                throw new ScrimException('Cannot delete a slot that already has match results.');
            }

            $slotTemplate = $session->slotTemplate;
            $slotTemplateId = $session->slot_template_id;

            foreach ($session->matches as $match) {
                $match->teams()->detach();
                $match->delete();
            }

            $session->delete();

            // Clean up one-off custom templates that are no longer used.
            if ($slotTemplate !== null && $slotTemplate->is_active === false) {
                $stillUsed = ScrimSession::query()
                    ->where('slot_template_id', $slotTemplateId)
                    ->exists();
                if (! $stillUsed) {
                    $slotTemplate->delete();
                }
            }
        });
    }

    /**
     * Import all confirmed session squads missing from a match, with sequential slots.
     *
     * @return array{imported: int}
     */
    public function importConfirmedTeamsIntoMatch(ScrimSession $session, GameMatch $match, bool $shuffle = false): array
    {
        return DB::transaction(function () use ($session, $match, $shuffle): array {
            if ((int) $match->scrim_session_id !== (int) $session->id) {
                throw new ScrimException('Match does not belong to this session.');
            }

            $match->loadMissing('teams');

            $confirmed = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('status', ScrimBookingStatus::Confirmed)
                ->orderByRaw('CASE WHEN slot IS NULL THEN 1 ELSE 0 END')
                ->orderBy('slot')
                ->orderBy('id')
                ->get();

            $this->ensureBookingSlots($confirmed);

            $existingIds = $match->teams->pluck('id')->map(static fn ($id) => (int) $id)->all();
            $missing = $confirmed
                ->reject(static fn (ScrimBooking $b) => in_array((int) $b->team_id, $existingIds, true))
                ->values();

            if ($missing->isEmpty()) {
                return ['imported' => 0];
            }

            if ($shuffle) {
                $missing = $missing->shuffle()->values();
            }

            $usedSlots = $match->teams
                ->pluck('pivot.slot')
                ->filter(static fn ($s) => $s !== null)
                ->map(static fn ($s) => (int) $s)
                ->all();

            $imported = 0;
            foreach ($missing as $booking) {
                $preferred = $booking->slot !== null ? (int) $booking->slot : null;
                $slot = $preferred;
                if ($slot === null || in_array($slot, $usedSlots, true)) {
                    $slot = 1;
                    while (in_array($slot, $usedSlots, true)) {
                        $slot++;
                    }
                }

                $match->teams()->attach((int) $booking->team_id, [
                    'slot' => $slot,
                    'lane' => null,
                    'status' => MatchTeamStatus::Confirmed->value,
                ]);
                $usedSlots[] = $slot;
                $imported++;
            }

            return ['imported' => $imported];
        });
    }

    /**
     * Persist lobby slots for confirmed session bookings and sync onto all matches.
     *
     * @param  list<array{team_id: int, slot: int}>  $slots
     */
    public function updateSessionSlots(ScrimSession $session, array $slots): ScrimSession
    {
        return DB::transaction(function () use ($session, $slots): ScrimSession {
            /** @var ScrimSession $session */
            $session = ScrimSession::with(['matches.teams', 'series'])
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($slots === []) {
                throw new ScrimException('Provide at least one team slot assignment.');
            }

            $slotNumbers = array_map(static fn (array $row): int => (int) $row['slot'], $slots);
            if (count($slotNumbers) !== count(array_unique($slotNumbers))) {
                throw new ScrimException('Each squad must have a unique slot number.');
            }

            $confirmed = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('status', ScrimBookingStatus::Confirmed)
                ->get()
                ->keyBy('team_id');

            foreach ($slots as $row) {
                $teamId = (int) $row['team_id'];
                $slot = (int) $row['slot'];

                if ($slot < 1 || $slot > 100) {
                    throw new ScrimException('Slot numbers must be between 1 and 100.');
                }

                /** @var ScrimBooking|null $booking */
                $booking = $confirmed->get($teamId);
                if ($booking === null) {
                    throw new ScrimException('Only confirmed session teams can be assigned slots.');
                }

                $booking->update(['slot' => $slot]);
            }

            $confirmed = ScrimBooking::query()
                ->where('scrim_session_id', $session->id)
                ->where('status', ScrimBookingStatus::Confirmed)
                ->orderBy('slot')
                ->orderBy('id')
                ->get();

            if ($session->matches->isNotEmpty()) {
                $this->syncConfirmedTeamsOntoMatches($session, $confirmed);
                $this->applyBookingSlotsToMatches($session->fresh(['matches.teams']), $confirmed);
            }

            return $session->fresh(['matches.teams', 'bookings.team', 'series', 'slotTemplate']);
        });
    }

    /**
     * Assign the next free lobby slot to a confirmed booking (if empty).
     */
    public function assignNextBookingSlot(ScrimBooking $booking): ScrimBooking
    {
        if ($booking->slot !== null && (int) $booking->slot > 0) {
            return $booking;
        }

        $used = ScrimBooking::query()
            ->where('scrim_session_id', $booking->scrim_session_id)
            ->where('status', ScrimBookingStatus::Confirmed)
            ->whereNotNull('slot')
            ->where('id', '!=', $booking->id)
            ->pluck('slot')
            ->map(static fn ($s): int => (int) $s)
            ->all();

        $slot = 1;
        while (in_array($slot, $used, true)) {
            $slot++;
        }

        $booking->update(['slot' => $slot]);

        return $booking->fresh();
    }

    /**
     * Attach a newly confirmed team to all matches for the session.
     */
    public function attachTeamToSessionMatches(ScrimSession $session, int $teamId, ?int $preferredSlot = null): void
    {
        $session->loadMissing('matches.teams');

        $booking = ScrimBooking::query()
            ->where('scrim_session_id', $session->id)
            ->where('team_id', $teamId)
            ->where('status', ScrimBookingStatus::Confirmed)
            ->first();

        $slot = $preferredSlot
            ?? ($booking?->slot !== null ? (int) $booking->slot : null);

        foreach ($session->matches as $match) {
            if ($match->teams->contains('id', $teamId)) {
                if ($slot !== null) {
                    $match->teams()->updateExistingPivot($teamId, ['slot' => $slot]);
                }
                continue;
            }

            $nextSlot = $slot ?? (((int) $match->teams->max(fn ($t) => (int) ($t->pivot->slot ?? 0))) + 1);
            $match->teams()->attach($teamId, [
                'slot' => max(1, $nextSlot),
                'lane' => null,
                'status' => MatchTeamStatus::Confirmed->value,
            ]);
        }
    }

    /**
     * Remove a team from all session matches (and clear their match results).
     * Used when a confirmed booking is rejected or cancelled.
     */
    public function detachTeamFromSessionMatches(ScrimSession $session, int $teamId): void
    {
        DB::transaction(function () use ($session, $teamId): void {
            $session->loadMissing('matches');

            $matchIds = $session->matches->pluck('id')->all();
            if ($matchIds === []) {
                return;
            }

            $hadResults = \App\Models\MatchResult::query()
                ->whereIn('match_id', $matchIds)
                ->where('team_id', $teamId)
                ->exists();

            \App\Models\MatchResult::query()
                ->whereIn('match_id', $matchIds)
                ->where('team_id', $teamId)
                ->delete();

            \App\Models\PlayerResult::query()
                ->whereIn('match_id', $matchIds)
                ->where('team_id', $teamId)
                ->delete();

            foreach ($session->matches as $match) {
                $match->teams()->detach($teamId);
            }

            if ($hadResults) {
                $this->resultService->rebuildStandingsForSession($session->fresh() ?? $session);
            }
        });
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ScrimBooking>  $confirmed
     */
    private function ensureBookingSlots($confirmed): void
    {
        $used = [];
        foreach ($confirmed as $booking) {
            if ($booking->slot !== null && (int) $booking->slot > 0) {
                $used[] = (int) $booking->slot;
            }
        }

        foreach ($confirmed as $booking) {
            if ($booking->slot !== null && (int) $booking->slot > 0) {
                continue;
            }

            $slot = 1;
            while (in_array($slot, $used, true)) {
                $slot++;
            }
            $booking->update(['slot' => $slot]);
            $used[] = $slot;
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ScrimBooking>  $confirmed
     */
    private function syncConfirmedTeamsOntoMatches(ScrimSession $session, $confirmed): void
    {
        foreach ($confirmed as $booking) {
            $this->attachTeamToSessionMatches(
                $session,
                (int) $booking->team_id,
                $booking->slot !== null ? (int) $booking->slot : null,
            );
        }
    }

    /**
     * @param  \Illuminate\Support\Collection<int, ScrimBooking>  $confirmed
     */
    private function applyBookingSlotsToMatches(ScrimSession $session, $confirmed): void
    {
        $session->loadMissing('matches.teams');

        foreach ($session->matches as $match) {
            foreach ($confirmed as $booking) {
                if (! $match->teams->contains('id', (int) $booking->team_id)) {
                    continue;
                }

                $match->teams()->updateExistingPivot((int) $booking->team_id, [
                    'slot' => max(1, (int) $booking->slot),
                ]);
            }
        }
    }

    /**
     * Re-open a locked session for bookings (matches are kept).
     */
    public function unlockSession(ScrimSession $session): ScrimSession
    {
        return DB::transaction(function () use ($session): ScrimSession {
            /** @var ScrimSession $session */
            $session = ScrimSession::query()->lockForUpdate()->findOrFail($session->id);

            if ($session->status !== ScrimSessionStatus::Locked) {
                throw new ScrimException(
                    $session->status === ScrimSessionStatus::Live
                        ? 'Live sessions cannot be unlocked. Finish or cancel matches first.'
                        : 'Only locked sessions can be unlocked.',
                );
            }

            $session->update(['status' => ScrimSessionStatus::Open]);

            return $session->fresh(['matches.teams', 'bookings.team', 'series', 'slotTemplate']);
        });
    }

    public function markLive(ScrimSession $session): ScrimSession
    {
        if (! in_array($session->status, [ScrimSessionStatus::Locked, ScrimSessionStatus::Live], true)) {
            throw new ScrimException('Session must be locked before going live.');
        }

        if ($session->matches()->count() === 0) {
            $session = $this->lockAndCreateMatches($session);
        }

        $session->update(['status' => ScrimSessionStatus::Live]);

        return $session->fresh(['matches.teams']);
    }

    /**
     * @param  array{room_id?: ?string, room_password?: ?string, publish_room?: bool, match_id?: ?int}  $data
     */
    public function publishRoom(ScrimSession $session, array $data): GameMatch
    {
        $session->loadMissing('matches', 'bookings.team');

        if ($session->matches->isEmpty()) {
            throw new ScrimException('Lock the session to create matches before publishing a room.');
        }

        $matchId = isset($data['match_id']) ? (int) $data['match_id'] : null;
        /** @var GameMatch|null $match */
        $match = $matchId
            ? $session->matches->firstWhere('id', $matchId)
            : $session->matches->sortBy('match_number')->first();

        if ($match === null) {
            throw new ScrimException('Match not found for this session.');
        }

        $roomId = array_key_exists('room_id', $data) ? $data['room_id'] : $match->room_id;
        $roomPassword = array_key_exists('room_password', $data) ? $data['room_password'] : $match->room_password;
        $publish = (bool) ($data['publish_room'] ?? true);

        if ($publish && (trim((string) $roomId) === '')) {
            throw new ScrimException('Room ID is required to publish credentials.');
        }

        $match->update([
            'room_id' => $roomId,
            'room_password' => $roomPassword,
            'room_published_at' => $publish ? ($match->room_published_at ?? now()) : null,
        ]);

        if ($publish) {
            $userIds = $session->bookings
                ->where('status', ScrimBookingStatus::Confirmed)
                ->flatMap(fn (ScrimBooking $b) => [(int) $b->booked_by, (int) ($b->team?->owner_id ?? 0)])
                ->filter()
                ->unique()
                ->values()
                ->all();

            $dateQuery = $session->session_date?->toDateString();
            $this->notifications->dispatchToUsers(
                $userIds,
                NotificationType::RoomPublished,
                'Scrim room unlocked',
                'Room credentials are available for '.$session->series?->name.'.',
                actionUrl: '/player/scrims'.($dateQuery ? '?date='.$dateQuery : ''),
            );
        }

        return $match->fresh('teams');
    }

    public function onMatchCompleted(GameMatch $match): void
    {
        if (! $match->isScrimMatch() || $match->scrim_session_id === null) {
            return;
        }

        $session = ScrimSession::with('matches')->find($match->scrim_session_id);
        if ($session === null) {
            return;
        }

        $this->resultService->maybeFinalizeAfterMatch($match->fresh() ?? $match);
    }
}
