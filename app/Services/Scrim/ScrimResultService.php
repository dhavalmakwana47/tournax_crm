<?php

declare(strict_types=1);

namespace App\Services\Scrim;

use App\Enums\MatchStatus;
use App\Enums\NotificationType;
use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSessionStatus;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Models\PointSystem;
use App\Models\ScrimBooking;
use App\Models\ScrimSession;
use App\Models\ScrimSessionStanding;
use App\Services\Player\PlayerNotificationService;
use Illuminate\Support\Facades\DB;

final class ScrimResultService
{
    public function __construct(
        private readonly PlayerNotificationService $notifications,
    ) {}

    /**
     * Aggregate match_results into scrim_session_standings and mark session completed.
     */
    public function finalizeSession(ScrimSession $session): ScrimSession
    {
        return DB::transaction(function () use ($session): ScrimSession {
            $session = ScrimSession::with(['series', 'matches', 'bookings.team'])
                ->lockForUpdate()
                ->findOrFail($session->id);

            if ($session->status === ScrimSessionStatus::Completed) {
                return $session;
            }

            $matchIds = $session->matches->pluck('id')->all();
            $aggregates = [];

            if ($matchIds !== []) {
                $results = MatchResult::query()
                    ->whereIn('match_id', $matchIds)
                    ->get();

                foreach ($results as $result) {
                    $teamId = (int) $result->team_id;
                    if (! isset($aggregates[$teamId])) {
                        $aggregates[$teamId] = [
                            'matches' => 0,
                            'wins' => 0,
                            'kills' => 0,
                            'placement_points' => 0,
                            'kill_points' => 0,
                            'points' => 0,
                        ];
                    }

                    $aggregates[$teamId]['matches']++;
                    $aggregates[$teamId]['kills'] += (int) $result->kills;
                    $aggregates[$teamId]['placement_points'] += (int) $result->placement_points;
                    $aggregates[$teamId]['kill_points'] += (int) $result->kill_points;
                    $aggregates[$teamId]['points'] += (int) $result->total_points;
                    if ((int) $result->rank === 1) {
                        $aggregates[$teamId]['wins']++;
                    }
                }
            }

            // Ensure confirmed teams appear even with zero results
            foreach ($session->bookings->where('status', ScrimBookingStatus::Confirmed) as $booking) {
                $teamId = (int) $booking->team_id;
                $aggregates[$teamId] ??= [
                    'matches' => 0,
                    'wins' => 0,
                    'kills' => 0,
                    'placement_points' => 0,
                    'kill_points' => 0,
                    'points' => 0,
                ];
            }

            uasort($aggregates, static function (array $a, array $b): int {
                return [$b['points'], $b['kills'], $b['wins']] <=> [$a['points'], $a['kills'], $a['wins']];
            });

            ScrimSessionStanding::query()->where('scrim_session_id', $session->id)->delete();

            $rank = 1;
            foreach ($aggregates as $teamId => $row) {
                ScrimSessionStanding::create([
                    'scrim_session_id' => $session->id,
                    'team_id' => $teamId,
                    'rank' => $rank,
                    'matches' => $row['matches'],
                    'wins' => $row['wins'],
                    'kills' => $row['kills'],
                    'placement_points' => $row['placement_points'],
                    'kill_points' => $row['kill_points'],
                    'points' => $row['points'],
                ]);
                $rank++;
            }

            $session->update(['status' => ScrimSessionStatus::Completed]);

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
                NotificationType::ResultUploaded,
                'Scrim results ready',
                'Instant standings are live for '.$session->series?->name.'.',
                actionUrl: '/player/scrims'.($dateQuery ? '?date='.$dateQuery : ''),
            );

            return $session->fresh(['standings.team', 'matches']);
        });
    }

    /**
     * Resolve point system for a scrim match.
     * Priority: session override → series setting → global default.
     */
    public function resolvePointSystem(GameMatch $match): ?PointSystem
    {
        $match->loadMissing(['scrimSession.pointSystem.rules', 'scrimSession.series.pointSystem.rules']);
        $session = $match->scrimSession;

        if ($session?->points_system_id) {
            $sessionPs = $session->pointSystem?->loadMissing('rules')
                ?? PointSystem::with('rules')->find($session->points_system_id);
            if ($sessionPs !== null) {
                return $sessionPs;
            }
        }

        $series = $session?->series;
        if ($series?->points_system_id) {
            $seriesPs = $series->pointSystem?->loadMissing('rules')
                ?? PointSystem::with('rules')->find($series->points_system_id);
            if ($seriesPs !== null) {
                return $seriesPs;
            }
        }

        return $this->resolveGlobalDefaultPointSystem();
    }

    /**
     * Effective point system for a session (same fallback chain as matches).
     *
     * @return array{source: string, point_system: ?PointSystem}
     */
    public function resolveEffectivePointSystemForSession(ScrimSession $session): array
    {
        $session->loadMissing(['pointSystem.rules', 'series.pointSystem.rules']);

        if ($session->points_system_id) {
            $ps = $session->pointSystem?->loadMissing('rules')
                ?? PointSystem::with('rules')->find($session->points_system_id);
            if ($ps !== null) {
                return ['source' => 'session', 'point_system' => $ps];
            }
        }

        $series = $session->series;
        if ($series?->points_system_id) {
            $ps = $series->pointSystem?->loadMissing('rules')
                ?? PointSystem::with('rules')->find($series->points_system_id);
            if ($ps !== null) {
                return ['source' => 'series', 'point_system' => $ps];
            }
        }

        return [
            'source' => 'global',
            'point_system' => $this->resolveGlobalDefaultPointSystem(),
        ];
    }

    private function resolveGlobalDefaultPointSystem(): ?PointSystem
    {
        return PointSystem::with('rules')
            ->whereNull('group_id')
            ->where('is_default', true)
            ->where('status', true)
            ->first();
    }

    public function maybeFinalizeAfterMatch(GameMatch $match): void
    {
        if (! $match->isScrimMatch() || $match->scrim_session_id === null) {
            return;
        }

        // Ensure this match is marked completed when results exist
        if ($match->status !== MatchStatus::Completed) {
            $match->update([
                'status' => MatchStatus::Completed,
                'ended_at' => $match->ended_at ?? now(),
            ]);
        }

        $session = ScrimSession::find($match->scrim_session_id);
        if ($session === null) {
            return;
        }

        if ($this->allActiveMatchesCompleted($session)) {
            $this->finalizeSession($session);

            return;
        }

        if ($session->status === ScrimSessionStatus::Locked) {
            $session->update(['status' => ScrimSessionStatus::Live]);
        }

        $this->rebuildStandings($session);
    }

    /**
     * Rebuild standings after results are cleared or partially updated.
     */
    public function rebuildStandingsAfterResultsChange(GameMatch $match): void
    {
        if (! $match->isScrimMatch() || $match->scrim_session_id === null) {
            return;
        }

        $session = ScrimSession::find($match->scrim_session_id);
        if ($session === null) {
            return;
        }

        $this->rebuildStandingsForSession($session);
    }

    /**
     * Rebuild session standings (and reopen completed sessions when matches remain unfinished).
     */
    public function rebuildStandingsForSession(ScrimSession $session): void
    {
        if ($this->allActiveMatchesCompleted($session)) {
            $this->finalizeSession($session->fresh() ?? $session);

            return;
        }

        if ($session->status === ScrimSessionStatus::Completed) {
            $session->update(['status' => ScrimSessionStatus::Live]);
        }

        $this->rebuildStandings($session->fresh() ?? $session);
    }

    /**
     * Auto-complete only when every non-cancelled match is completed and at least one has results.
     * Cancelling leftover shells alone must not finalize the session.
     */
    private function allActiveMatchesCompleted(ScrimSession $session): bool
    {
        $matches = GameMatch::query()
            ->where('scrim_session_id', $session->id)
            ->get(['id', 'status']);

        if ($matches->isEmpty()) {
            return false;
        }

        $active = $matches->filter(
            static fn (GameMatch $m): bool => $m->status !== MatchStatus::Cancelled,
        );

        if ($active->isEmpty()) {
            return false;
        }

        $allCompleted = $active->every(
            static fn (GameMatch $m): bool => $m->status === MatchStatus::Completed,
        );
        if (! $allCompleted) {
            return false;
        }

        return MatchResult::query()
            ->whereIn('match_id', $active->pluck('id')->all())
            ->exists();
    }

    private function rebuildStandings(?ScrimSession $session): void
    {
        if ($session === null) {
            return;
        }

        DB::transaction(function () use ($session): void {
            $session = ScrimSession::with(['matches', 'bookings.team'])
                ->lockForUpdate()
                ->findOrFail($session->id);

            $matchIds = $session->matches->pluck('id')->all();
            $aggregates = [];

            if ($matchIds !== []) {
                $results = MatchResult::query()
                    ->whereIn('match_id', $matchIds)
                    ->get();

                foreach ($results as $result) {
                    $teamId = (int) $result->team_id;
                    if (! isset($aggregates[$teamId])) {
                        $aggregates[$teamId] = [
                            'matches' => 0,
                            'wins' => 0,
                            'kills' => 0,
                            'placement_points' => 0,
                            'kill_points' => 0,
                            'points' => 0,
                        ];
                    }

                    $aggregates[$teamId]['matches']++;
                    $aggregates[$teamId]['kills'] += (int) $result->kills;
                    $aggregates[$teamId]['placement_points'] += (int) $result->placement_points;
                    $aggregates[$teamId]['kill_points'] += (int) $result->kill_points;
                    $aggregates[$teamId]['points'] += (int) $result->total_points;
                    if ((int) $result->rank === 1) {
                        $aggregates[$teamId]['wins']++;
                    }
                }
            }

            foreach ($session->bookings->where('status', ScrimBookingStatus::Confirmed) as $booking) {
                $teamId = (int) $booking->team_id;
                $aggregates[$teamId] ??= [
                    'matches' => 0,
                    'wins' => 0,
                    'kills' => 0,
                    'placement_points' => 0,
                    'kill_points' => 0,
                    'points' => 0,
                ];
            }

            uasort($aggregates, static function (array $a, array $b): int {
                return [$b['points'], $b['kills'], $b['wins']] <=> [$a['points'], $a['kills'], $a['wins']];
            });

            ScrimSessionStanding::query()->where('scrim_session_id', $session->id)->delete();

            $rank = 1;
            foreach ($aggregates as $teamId => $row) {
                ScrimSessionStanding::create([
                    'scrim_session_id' => $session->id,
                    'team_id' => $teamId,
                    'rank' => $rank,
                    'matches' => $row['matches'],
                    'wins' => $row['wins'],
                    'kills' => $row['kills'],
                    'placement_points' => $row['placement_points'],
                    'kill_points' => $row['kill_points'],
                    'points' => $row['points'],
                ]);
                $rank++;
            }
        });
    }
}
