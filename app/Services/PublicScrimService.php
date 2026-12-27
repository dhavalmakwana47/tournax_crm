<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Repositories\Contracts\ScrimRepositoryInterface;

final class PublicScrimService
{
    public function __construct(
        private readonly ScrimRepositoryInterface $scrimRepository,
    ) {}

    /**
     * @return list<array<string, mixed>>
     */
    public function getRecentShowcase(int $limit = 2): array
    {
        return $this->scrimRepository
            ->getRecentPublicShowcase(max(1, $limit))
            ->map(fn (ScrimSeries $series): array => $this->serializeSeriesCard($series))
            ->values()
            ->all();
    }

    /**
     * @return array{series: list<array<string, mixed>>, counts: array{active: int, all: int}}
     */
    public function listShowcase(?string $search = null, ?int $gameId = null): array
    {
        $query = ScrimSeries::query()
            ->with([
                'game:id,name,slug',
                'creator:id,name',
                'creator.organization:id,user_id,name,logo_path',
                'slotTemplates' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
            ])
            ->withCount([
                'sessions as open_sessions_count' => fn ($q) => $q
                    ->where('status', ScrimSessionStatus::Open->value)
                    ->whereDate('session_date', '>=', now()->toDateString()),
            ])
            ->where('status', ScrimSeriesStatus::Active);

        if ($gameId) {
            $query->where('game_id', $gameId);
        }

        if ($search !== null && trim($search) !== '') {
            $term = '%'.mb_strtolower(trim($search)).'%';
            $query->where(function ($q) use ($term): void {
                $q->whereRaw('LOWER(name) like ?', [$term])
                    ->orWhereRaw('LOWER(description) like ?', [$term]);
            });
        }

        $series = $query->orderBy('name')->get();

        return [
            'series' => $series->map(fn (ScrimSeries $s) => $this->serializeSeriesCard($s))->values()->all(),
            'counts' => [
                'active' => $series->count(),
                'all' => $series->count(),
            ],
        ];
    }

    public function findActiveBySlug(string $slug): ScrimSeries
    {
        return ScrimSeries::query()
            ->with([
                'game:id,name,slug',
                'creator:id,name',
                'creator.organization:id,user_id,name,contact_email,description,logo_path',
                'creator.organization.links:id,organization_id,title,url,sort_order',
                'slotTemplates' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'pointSystem.rules' => fn ($q) => $q->orderBy('placement'),
            ])
            ->where('slug', $slug)
            ->where('status', ScrimSeriesStatus::Active)
            ->firstOrFail();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function openSessionsForDate(ScrimSeries $series, string $date): array
    {
        return ScrimSession::query()
            ->with([
                'slotTemplate',
                'bookings' => fn ($q) => $q->whereIn('status', [
                    ScrimBookingStatus::Confirmed->value,
                    ScrimBookingStatus::Pending->value,
                ])->orderBy('slot')->orderBy('id'),
                'bookings.team:id,name,short_name,country',
                'bookings.team.players:id,team_id,name,role',
                'matches' => fn ($q) => $q->orderBy('match_number')->orderBy('id'),
                'standings.team:id,name,short_name',
            ])
            ->withCount('standings')
            ->where('scrim_series_id', $series->id)
            ->whereIn('status', [
                ScrimSessionStatus::Open->value,
                ScrimSessionStatus::Locked->value,
                ScrimSessionStatus::Live->value,
                ScrimSessionStatus::Completed->value,
            ])
            ->whereDate('session_date', $date)
            ->orderBy('starts_at')
            ->get()
            ->map(function (ScrimSession $session) use ($series) {
                $capacity = $session->slotTemplate?->resolvedCapacity()
                    ?? (int) $series->max_teams_per_slot;
                $confirmed = $session->bookings
                    ->where('status', ScrimBookingStatus::Confirmed)
                    ->count();
                $pending = $session->bookings
                    ->where('status', ScrimBookingStatus::Pending)
                    ->count();
                $occupied = $confirmed + $pending;
                $status = $session->status instanceof \BackedEnum ? $session->status->value : (string) $session->status;
                $now = now();
                $opensAt = $session->booking_opens_at;
                $closesAt = $session->booking_closes_at;
                $withinWindow = ($opensAt === null || $now->gte($opensAt))
                    && ($closesAt === null || $now->lte($closesAt));
                $hasOpenSpot = $occupied < $capacity;
                $bookable = $status === ScrimSessionStatus::Open->value && $withinWindow && $hasOpenSpot;
                $notBookableReason = null;
                if (! $bookable) {
                    if ($status !== ScrimSessionStatus::Open->value) {
                        $notBookableReason = match ($status) {
                            ScrimSessionStatus::Locked->value => 'locked — booking closed',
                            ScrimSessionStatus::Live->value => 'live — booking closed',
                            ScrimSessionStatus::Completed->value => 'completed',
                            default => 'not open for booking',
                        };
                    } elseif (! $hasOpenSpot) {
                        $notBookableReason = 'slot full';
                    } elseif ($opensAt !== null && $now->lt($opensAt)) {
                        $notBookableReason = 'opens '.\App\Support\TimeDisplay::dateTimeShort($opensAt);
                    } elseif ($closesAt !== null && $now->gt($closesAt)) {
                        $notBookableReason = 'closed '.\App\Support\TimeDisplay::dateTimeShort($closesAt)
                            .' (closes before start)';
                    } else {
                        $notBookableReason = 'not open for booking';
                    }
                }
                return [
                    'id' => $session->id,
                    'status' => $status,
                    'bookable' => $bookable,
                    'not_bookable_reason' => $notBookableReason,
                    'slot_label' => $session->slotTemplate?->displayLabel() ?? 'Slot',
                    'starts_at' => \App\Support\TimeDisplay::time($session->starts_at),
                    'ends_at' => \App\Support\TimeDisplay::time($session->ends_at),
                    'session_date' => $session->session_date?->toDateString(),
                    'confirmed_count' => $confirmed,
                    'pending_count' => $pending,
                    'capacity' => $capacity,
                    'spots_left' => max(0, $capacity - $occupied),
                    'booking_opens_at' => $session->booking_opens_at?->toIso8601String(),
                    'booking_closes_at' => $session->booking_closes_at?->toIso8601String(),
                    'booking_opens_label' => \App\Support\TimeDisplay::dateTimeShort($session->booking_opens_at),
                    'booking_closes_label' => \App\Support\TimeDisplay::dateTimeShort($session->booking_closes_at),
                    'has_standings' => (int) ($session->standings_count ?? 0) > 0,
                    'matches_count' => $session->matches->count(),
                    'matches' => $session->matches->map(static fn ($m): array => [
                        'id' => $m->id,
                        'match_number' => $m->match_number,
                        'name' => $m->name,
                        'map' => $m->map,
                        'scheduled_at' => $m->scheduled_at?->toIso8601String(),
                        'scheduled_label' => \App\Support\TimeDisplay::dateTimeShort($m->scheduled_at),
                        'status' => $m->status instanceof \BackedEnum ? $m->status->value : $m->status,
                        'room_published' => $m->hasPublishedRoom(),
                    ])->values()->all(),
                    'leaderboard_url' => '/scrims/'.$series->slug.'/slots/'.$session->id.'/leaderboard',
                    'standings' => $session->standings
                        ->sortBy('rank')
                        ->values()
                        ->map(static fn ($row): array => [
                            'rank'       => (int) $row->rank,
                            'points'     => (int) $row->points,
                            'kills'      => (int) $row->kills,
                            'wins'       => (int) $row->wins,
                            'matches'    => (int) $row->matches,
                            'team_id'    => (int) $row->team_id,
                            'team_name'  => $row->team?->name,
                            'short_name' => $row->team?->short_name,
                        ])
                        ->all(),
                    'participants' => $session->bookings
                        ->where('status', ScrimBookingStatus::Confirmed)
                        ->filter(static fn ($booking): bool => $booking->team !== null)
                        ->values()
                        ->map(static fn ($booking): array => [
                            'booking_id'  => $booking->id,
                            'slot_number' => $booking->slot !== null ? (int) $booking->slot : null,
                            'team_id'     => $booking->team->id,
                            'name'        => $booking->team->name,
                            'short_name'  => $booking->team->short_name,
                            'country'     => $booking->team->country,
                            'players'     => $booking->team->players->map(static fn ($player): array => [
                                'id'   => $player->id,
                                'name' => $player->name,
                                'role' => $player->role instanceof \BackedEnum ? $player->role->value : $player->role,
                            ])->values()->all(),
                        ])
                        ->all(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @return array{
     *     id: int,
     *     slot_label: string,
     *     session_date: ?string,
     *     starts_at: ?string,
     *     ends_at: ?string,
     *     status: string,
     *     confirmed_count: int,
     *     capacity: int,
     *     standings: list<array<string, mixed>>
     * }
     */
    public function serializeSessionLeaderboard(ScrimSeries $series, ScrimSession $session): array
    {
        $session->loadMissing(['slotTemplate', 'standings.team:id,name,short_name']);

        $capacity = $session->slotTemplate?->resolvedCapacity()
            ?? (int) $series->max_teams_per_slot;
        $confirmed = $session->bookings()
            ->where('status', ScrimBookingStatus::Confirmed)
            ->count();
        $status = $session->status instanceof \BackedEnum
            ? $session->status->value
            : (string) $session->status;

        $standings = $session->standings->map(static fn ($row) => [
            'rank' => (int) $row->rank,
            'points' => (int) $row->points,
            'kills' => (int) $row->kills,
            'wins' => (int) $row->wins,
            'matches' => (int) $row->matches,
            'team_name' => $row->team?->name,
            'short_name' => $row->team?->short_name,
        ])->values()->all();

        return [
            'id' => $session->id,
            'slot_label' => $session->slotTemplate?->displayLabel() ?? 'Slot',
            'session_date' => $session->session_date?->toDateString(),
            'starts_at' => \App\Support\TimeDisplay::time($session->starts_at),
            'ends_at' => \App\Support\TimeDisplay::time($session->ends_at),
            'status' => $status,
            'confirmed_count' => $confirmed,
            'capacity' => $capacity,
            'standings' => $standings,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function serializeSeriesDetail(ScrimSeries $series): array
    {
        return [
            ...$this->serializeSeriesCard($series),
            'description' => $series->description,
            'days_of_week' => $series->days_of_week ?? [],
            'matches_per_session' => $series->matches_per_session,
            'max_teams_per_slot' => $series->max_teams_per_slot,
            'max_players_per_team' => $series->max_players_per_team,
            'auto_confirm_bookings' => (bool) $series->auto_confirm_bookings,
            'booking_opens_hours_before' => $series->booking_opens_hours_before,
            'booking_closes_minutes_before' => $series->booking_closes_minutes_before,
            'start_date' => $series->start_date?->toDateString(),
            'end_date' => $series->end_date?->toDateString(),
            'point_system' => $series->pointSystem ? [
                'id' => $series->pointSystem->id,
                'name' => $series->pointSystem->name,
                'kill_point' => (float) $series->pointSystem->kill_point,
                'rules' => $series->pointSystem->relationLoaded('rules')
                    ? $series->pointSystem->rules->map(static fn ($r): array => [
                        'placement'        => (int) $r->placement,
                        'placement_points' => (int) $r->placement_points,
                    ])->values()->all()
                    : [],
            ] : null,
            'slots' => $series->slotTemplates->map(static fn ($s) => [
                'id' => $s->id,
                'label' => $s->displayLabel(),
                'start_time' => \App\Support\TimeDisplay::clock(substr((string) $s->start_time, 0, 5))
                    ?? substr((string) $s->start_time, 0, 5),
                'end_time' => \App\Support\TimeDisplay::clock(substr((string) $s->end_time, 0, 5))
                    ?? substr((string) $s->end_time, 0, 5),
                'capacity' => $s->resolvedCapacity(),
            ])->values()->all(),
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeSeriesCard(ScrimSeries $series): array
    {
        $org = $series->creator?->organization;

        return [
            'id' => $series->id,
            'name' => $series->name,
            'slug' => $series->slug,
            'whatsapp_number' => $series->whatsappDigits(),
            'mode' => $series->mode instanceof \BackedEnum ? $series->mode->value : $series->mode,
            'status' => $series->status instanceof \BackedEnum ? $series->status->value : $series->status,
            'description' => $series->description,
            'game' => $series->game ? [
                'id' => $series->game->id,
                'name' => $series->game->name,
                'slug' => $series->game->slug,
            ] : null,
            'organizer' => [
                'name' => $series->creator?->name,
                'organization' => $org ? [
                    'name' => $org->name,
                    'contact_email' => $org->contact_email,
                    'description' => $org->description,
                    'logo_url' => $org->logoPublicUrl(),
                    'links' => $org->relationLoaded('links')
                        ? $org->links->map(static fn ($link): array => [
                            'title' => $link->title,
                            'url'   => $link->url,
                        ])->values()->all()
                        : [],
                ] : null,
            ],
            'max_teams_per_slot' => $series->max_teams_per_slot,
            'max_players_per_team' => $series->max_players_per_team,
            'matches_per_session' => $series->matches_per_session,
            'open_sessions_count' => (int) ($series->open_sessions_count ?? 0),
            'slot_count' => $series->slotTemplates->count(),
            'register_url' => '/scrims/'.$series->slug.'/register',
            'detail_url' => '/scrims/'.$series->slug,
        ];
    }
}
