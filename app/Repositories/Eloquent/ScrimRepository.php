<?php

declare(strict_types=1);

namespace App\Repositories\Eloquent;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Models\Player;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\DB;

class ScrimRepository implements ScrimRepositoryInterface
{
    public function findById(int $seriesId): ScrimSeries
    {
        return ScrimSeries::with([
            'game:id,name,slug',
            'slotTemplates' => static fn ($q) => $q->orderBy('sort_order'),
        ])->findOrFail($seriesId);
    }

    public function findSessionWithSeries(int $sessionId): ScrimSession
    {
        return ScrimSession::with(['series', 'slotTemplate'])->findOrFail($sessionId);
    }

    public function lockSessionForImport(int $sessionId): ScrimSession
    {
        return ScrimSession::with(['series', 'slotTemplate'])
            ->lockForUpdate()
            ->findOrFail($sessionId);
    }

    public function getRegisteredTeamNamesInSession(int $sessionId): array
    {
        return ScrimBooking::query()
            ->join('teams', 'teams.id', '=', 'scrim_bookings.team_id')
            ->where('scrim_bookings.scrim_session_id', $sessionId)
            ->whereNotIn('scrim_bookings.status', [
                ScrimBookingStatus::Cancelled->value,
                ScrimBookingStatus::Rejected->value,
            ])
            ->pluck('teams.name')
            ->map(static fn (string $name): string => mb_strtolower(trim($name)))
            ->unique()
            ->values()
            ->all();
    }

    public function getRegisteredGameUidsInSession(int $sessionId): array
    {
        return Player::query()
            ->whereNotNull('game_uid')
            ->where('game_uid', '!=', '')
            ->whereIn('team_id', static function ($sub) use ($sessionId): void {
                $sub->select('team_id')
                    ->from('scrim_bookings')
                    ->where('scrim_session_id', $sessionId)
                    ->whereNotIn('status', [
                        ScrimBookingStatus::Cancelled->value,
                        ScrimBookingStatus::Rejected->value,
                    ]);
            })
            ->pluck('game_uid')
            ->map(static fn (string $uid): string => mb_strtolower(trim($uid)))
            ->unique()
            ->values()
            ->all();
    }

    public function getSessionBookingsWithPlayers(int $sessionId): Collection
    {
        return ScrimBooking::query()
            ->with(['team.players'])
            ->where('scrim_session_id', $sessionId)
            ->whereNotIn('status', [
                ScrimBookingStatus::Cancelled->value,
                ScrimBookingStatus::Rejected->value,
            ])
            ->orderBy('slot')
            ->orderBy('id')
            ->get();
    }

    public function nextAvailableSlotNumber(int $sessionId): int
    {
        $max = ScrimBooking::query()
            ->where('scrim_session_id', $sessionId)
            ->max('slot');

        return ((int) ($max ?? 0)) + 1;
    }

    public function createConfirmedBooking(
        int $sessionId,
        int $teamId,
        int $organizerId,
        int $slotNumber,
        string $referenceCode
    ): ScrimBooking {
        return ScrimBooking::query()->create([
            'scrim_session_id' => $sessionId,
            'team_id'          => $teamId,
            'booked_by'        => $organizerId,
            'slot'             => $slotNumber,
            'reference_code'   => $referenceCode,
            'status'           => ScrimBookingStatus::Confirmed->value,
            'reviewed_at'      => now(),
        ]);
    }

    public function getPublicForSitemap(): Collection
    {
        return ScrimSeries::query()
            ->where('status', ScrimSeriesStatus::Active->value)
            ->whereNotNull('slug')
            ->select(['id', 'slug', 'status', 'updated_at'])
            ->orderByDesc('updated_at')
            ->get();
    }

    public function getRecentPublicShowcase(int $limit): Collection
    {
        return ScrimSeries::query()
            ->with([
                'game:id,name,slug',
                'creator:id,name',
                'creator.organization:id,user_id,name,logo_path',
                'slotTemplates' => static fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            ])
            ->withCount([
                'sessions as open_sessions_count' => static fn ($q) => $q
                    ->where('status', ScrimSessionStatus::Open->value)
                    ->whereDate('session_date', '>=', now()->toDateString()),
            ])
            ->where('status', ScrimSeriesStatus::Active)
            ->latest('id')
            ->limit($limit)
            ->get();
    }

    public function getCumulativeStandings(int $seriesId, ?string $fromDate = null, ?string $toDate = null): SupportCollection
    {
        return DB::table('match_results')
            ->join('matches', 'matches.id', '=', 'match_results.match_id')
            ->join('scrim_sessions', 'scrim_sessions.id', '=', 'matches.scrim_session_id')
            ->join('teams', 'teams.id', '=', 'match_results.team_id')
            ->where('scrim_sessions.scrim_series_id', $seriesId)
            ->when($fromDate !== null && $fromDate !== '', static fn ($q) => $q->whereDate('scrim_sessions.session_date', '>=', $fromDate))
            ->when($toDate !== null && $toDate !== '', static fn ($q) => $q->whereDate('scrim_sessions.session_date', '<=', $toDate))
            ->groupBy('match_results.team_id', 'teams.name', 'teams.short_name', 'teams.country')
            ->selectRaw('
                match_results.team_id as team_id,
                teams.name as team_name,
                teams.short_name as short_name,
                teams.country as country,
                COUNT(DISTINCT match_results.match_id) as matches_played,
                COUNT(DISTINCT scrim_sessions.id) as sessions_played,
                SUM(CASE WHEN match_results.rank = 1 THEN 1 ELSE 0 END) as wins,
                SUM(COALESCE(match_results.kills, match_results.finishes, 0)) as total_kills,
                SUM(COALESCE(match_results.placement_points, 0)) as placement_points,
                SUM(COALESCE(match_results.kill_points, 0)) as kill_points,
                SUM(COALESCE(match_results.total_points, 0)) as total_points
            ')
            ->orderByDesc('total_points')
            ->orderByDesc('placement_points')
            ->orderByDesc('kill_points')
            ->orderByDesc('total_kills')
            ->orderByDesc('wins')
            ->orderBy('teams.name')
            ->get();
    }

    public function adminDatatableQuery(?string $status = null, ?int $gameId = null): Builder
    {
        return ScrimSeries::query()
            ->with([
                'game:id,name',
                'creator:id,name,email',
                'creator.organization:id,user_id,name',
            ])
            ->withCount(['sessions', 'bookings'])
            ->when($status !== null && $status !== '', static fn (Builder $q) => $q->where('scrim_series.status', $status))
            ->when($gameId !== null && $gameId > 0, static fn (Builder $q) => $q->where('scrim_series.game_id', $gameId));
    }

    /**
     * @return array{all: int, draft: int, active: int, paused: int, closed: int}
     */
    public function countAllGroupedByStatus(): array
    {
        $counts = ScrimSeries::query()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $draft  = (int) ($counts[ScrimSeriesStatus::Draft->value] ?? 0);
        $active = (int) ($counts[ScrimSeriesStatus::Active->value] ?? 0);
        $paused = (int) ($counts[ScrimSeriesStatus::Paused->value] ?? 0);
        $closed = (int) ($counts[ScrimSeriesStatus::Closed->value] ?? 0);

        return [
            'all'    => $draft + $active + $paused + $closed,
            'draft'  => $draft,
            'active' => $active,
            'paused' => $paused,
            'closed' => $closed,
        ];
    }

    public function updateStatus(ScrimSeries $series, ScrimSeriesStatus $status): ScrimSeries
    {
        $series->update(['status' => $status->value]);

        return $series->fresh(['game:id,name', 'creator:id,name,email']) ?? $series;
    }

    public function delete(ScrimSeries $series): bool
    {
        return (bool) $series->delete();
    }
}

