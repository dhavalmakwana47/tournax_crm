<?php

declare(strict_types=1);

namespace App\Services;

use App\Enums\ScrimBookingStatus;
use App\Enums\ScrimSeriesStatus;
use App\Enums\ScrimSessionStatus;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;

final class PublicScrimService
{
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
                'creator.organization:id,user_id,name,logo_path',
                'slotTemplates' => fn ($q) => $q->where('is_active', true)->orderBy('sort_order'),
                'pointSystem:id,name,kill_point',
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
            ->with(['slotTemplate', 'bookings' => fn ($q) => $q->where('status', ScrimBookingStatus::Confirmed)])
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
                $confirmed = $session->bookings->count();
                $status = $session->status instanceof \BackedEnum ? $session->status->value : (string) $session->status;
                $now = now();
                $opensAt = $session->booking_opens_at;
                $closesAt = $session->booking_closes_at;
                $withinWindow = ($opensAt === null || $now->gte($opensAt))
                    && ($closesAt === null || $now->lte($closesAt));
                $bookable = $status === ScrimSessionStatus::Open->value && $withinWindow;

                return [
                    'id' => $session->id,
                    'status' => $status,
                    'bookable' => $bookable,
                    'slot_label' => $session->slotTemplate?->displayLabel() ?? 'Slot',
                    'starts_at' => $session->starts_at?->format('H:i'),
                    'ends_at' => $session->ends_at?->format('H:i'),
                    'session_date' => $session->session_date?->toDateString(),
                    'confirmed_count' => $confirmed,
                    'capacity' => $capacity,
                    'spots_left' => max(0, $capacity - $confirmed),
                    'booking_opens_at' => $session->booking_opens_at?->toIso8601String(),
                    'booking_closes_at' => $session->booking_closes_at?->toIso8601String(),
                ];
            })
            ->values()
            ->all();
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
            'start_date' => $series->start_date?->toDateString(),
            'end_date' => $series->end_date?->toDateString(),
            'point_system' => $series->pointSystem ? [
                'id' => $series->pointSystem->id,
                'name' => $series->pointSystem->name,
            ] : null,
            'slots' => $series->slotTemplates->map(static fn ($s) => [
                'id' => $s->id,
                'label' => $s->displayLabel(),
                'start_time' => $s->start_time,
                'end_time' => $s->end_time,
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
                    'logo_url' => $org->logoPublicUrl(),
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
