<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\ScrimBookingStatus;
use App\Models\ScrimBooking;
use App\Models\Team;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

final class PlayerScrimBookingService
{
    /**
     * @return array{
     *     bookings: list<array<string, mixed>>,
     *     counts: array<string, int>,
     *     pagination: array<string, mixed>
     * }
     */
    public function buildTracker(
        int $userId,
        string $status = 'pending',
        string $search = '',
        int $page = 1,
        int $perPage = 10,
    ): array {
        $status = strtolower(trim($status));
        $allowed = ['all', 'pending', 'confirmed', 'waitlisted', 'rejected', 'cancelled'];
        if (! in_array($status, $allowed, true)) {
            $status = 'pending';
        }

        $perPage = max(1, min(50, $perPage));
        $page = max(1, $page);
        $search = trim($search);

        $teamIds = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        $baseScope = static function ($q) use ($userId, $teamIds): void {
            $q->where('booked_by', $userId)->orWhereIn('team_id', $teamIds);
        };

        $query = ScrimBooking::query()
            ->with([
                'team.players',
                'session.series.game',
                'session.slotTemplate',
                'session.standings.team',
                'session.matches',
            ])
            ->where($baseScope);

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('reference_code', 'like', $like)
                    ->orWhereHas('team', static fn ($tq) => $tq->where('name', 'like', $like)->orWhere('short_name', 'like', $like))
                    ->orWhereHas('session.series', static fn ($sq) => $sq->where('name', 'like', $like));
            });
        }

        /** @var LengthAwarePaginator $paginator */
        $paginator = $query
            ->orderByDesc('created_at')
            ->paginate($perPage, ['*'], 'page', $page)
            ->withQueryString();

        $bookings = Collection::make($paginator->items())
            ->map(fn (ScrimBooking $booking) => $this->formatBooking($booking, $userId));

        return [
            'bookings' => $bookings->values()->all(),
            'counts' => $this->countStatuses($userId, $teamIds),
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
            ],
        ];
    }

    /**
     * @return array<string, int>
     */
    public function countStatusesForUser(int $userId): array
    {
        $teamIds = Team::query()
            ->where(function ($q) use ($userId): void {
                $q->where('owner_id', $userId)->orWhere('created_by', $userId);
            })
            ->orWhereHas('players', fn ($q) => $q->where('user_id', $userId))
            ->pluck('id');

        return $this->countStatuses($userId, $teamIds);
    }

    /**
     * @param  Collection<int, int>|list<int>  $teamIds
     * @return array<string, int>
     */
    private function countStatuses(int $userId, Collection|array $teamIds): array
    {
        $rows = ScrimBooking::query()
            ->where(function ($q) use ($userId, $teamIds): void {
                $q->where('booked_by', $userId)->orWhereIn('team_id', $teamIds);
            })
            ->selectRaw('status, COUNT(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $pending = (int) ($rows[ScrimBookingStatus::Pending->value] ?? 0);
        $confirmed = (int) ($rows[ScrimBookingStatus::Confirmed->value] ?? 0);
        $waitlisted = (int) ($rows[ScrimBookingStatus::Waitlisted->value] ?? 0);
        $rejected = (int) ($rows[ScrimBookingStatus::Rejected->value] ?? 0);
        $cancelled = (int) ($rows[ScrimBookingStatus::Cancelled->value] ?? 0);

        return [
            'all' => $pending + $confirmed + $waitlisted + $rejected + $cancelled,
            'pending' => $pending,
            'confirmed' => $confirmed,
            'waitlisted' => $waitlisted,
            'rejected' => $rejected,
            'cancelled' => $cancelled,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function formatBooking(ScrimBooking $booking, int $userId): array
    {
        $status = $booking->status instanceof \BackedEnum
            ? $booking->status->value
            : (string) $booking->status;
        $session = $booking->session;
        $series = $session?->series;
        $isConfirmed = $status === ScrimBookingStatus::Confirmed->value;
        $canCancel = in_array($status, [
            ScrimBookingStatus::Pending->value,
            ScrimBookingStatus::Confirmed->value,
            ScrimBookingStatus::Waitlisted->value,
        ], true) && (
            (int) $booking->booked_by === $userId
            || (int) ($booking->team?->owner_id ?? 0) === $userId
        );

        $standings = $isConfirmed
            ? ($session?->standings ?? collect())->map(static fn ($row) => [
                'rank' => (int) $row->rank,
                'points' => (int) $row->points,
                'kills' => (int) $row->kills,
                'wins' => (int) $row->wins,
                'matches' => (int) $row->matches,
                'team_id' => $row->team_id,
                'team_name' => $row->team?->name,
                'short_name' => $row->team?->short_name,
                'is_mine' => (int) $row->team_id === (int) $booking->team_id,
            ])->values()->all()
            : [];

        $rooms = $isConfirmed
            ? ($session?->matches ?? collect())->map(static fn ($m) => [
                'id' => $m->id,
                'match_number' => $m->match_number,
                'name' => $m->name ?: 'Match #'.($m->match_number ?? $m->id),
                'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
                'room_published' => $m->hasPublishedRoom(),
                'room_id' => $m->hasPublishedRoom() ? $m->room_id : null,
                'room_password' => $m->hasPublishedRoom() ? $m->room_password : null,
                'room_published_at' => $m->room_published_at?->diffForHumans(),
            ])->values()->all()
            : [];

        $players = ($booking->team?->players ?? collect())->map(static fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'game_uid' => $p->game_uid,
            'role' => $p->role instanceof \BackedEnum ? $p->role->value : $p->role,
        ])->values()->all();

        return [
            'id' => $booking->id,
            'type' => 'scrim',
            'reference_code' => $booking->reference_code,
            'status' => $status,
            'status_label' => Str::headline($status),
            'rejection_reason' => $booking->rejection_reason,
            'can_cancel' => $canCancel,
            'team_id' => $booking->team_id,
            'team_name' => $booking->team?->name,
            'short_name' => $booking->team?->short_name,
            'player_count' => count($players),
            'players' => $players,
            'series_name' => $series?->name,
            'series_slug' => $series?->slug,
            'series_url' => $series ? '/scrims/'.$series->slug : null,
            'register_url' => $series
                ? '/scrims/'.$series->slug.'/register'.($session?->session_date ? '?date='.$session->session_date->toDateString() : '')
                : null,
            'leaderboard_url' => ($series && $session)
                ? '/scrims/'.$series->slug.'/slots/'.$session->id.'/leaderboard'
                : null,
            'game' => $series?->game?->name,
            'mode' => $series?->mode instanceof \BackedEnum ? $series->mode->value : $series?->mode,
            'slot_label' => $session?->slotTemplate?->displayLabel(),
            'session_date' => $session?->session_date?->toDateString(),
            'session_date_label' => $session?->session_date?->format('M d, Y'),
            'starts_at' => \App\Support\TimeDisplay::time($session?->starts_at),
            'session_status' => $session?->status instanceof \BackedEnum
                ? $session->status->value
                : $session?->status,
            'session_id' => $booking->scrim_session_id,
            'created_at' => $booking->created_at?->diffForHumans(),
            'reviewed_at' => $booking->reviewed_at?->diffForHumans(),
            'has_standings' => count($standings) > 0,
            'has_published_room' => collect($rooms)->contains(fn (array $r): bool => (bool) $r['room_published']),
            'standings' => $standings,
            'rooms' => $rooms,
            'my_standing' => collect($standings)->firstWhere('is_mine', true),
            'url' => '/player/requests?type=scrims&status=pending&ref='.urlencode((string) ($booking->reference_code ?: '')),
        ];
    }
}
