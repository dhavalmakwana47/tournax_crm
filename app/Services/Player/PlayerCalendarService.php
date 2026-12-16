<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use BackedEnum;
use Illuminate\Support\Carbon;

final readonly class PlayerCalendarService
{
    private const TBD_PER_PAGE = 10;

    public function __construct(
        private PlayerMatchesRepositoryInterface $matchesRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildCalendar(int $userId, ?string $focusDate = null, int $tbdPage = 1): array
    {
        $teamIds = $this->matchesRepository->getTeamIdsForUser($userId);

        if ($teamIds === []) {
            return $this->emptyPayload($focusDate);
        }

        $anchor = $this->resolveAnchorDate($focusDate);
        [$from, $to] = $this->resolveWindow($anchor);

        $matches = $this->matchesRepository->getMatchesForTeamsBetween(
            $teamIds,
            $from->toDateString(),
            $to->toDateString(),
        );

        $tbdPaginator = $this->matchesRepository->paginateUnscheduledMatchesForTeams(
            $teamIds,
            $tbdPage,
            self::TBD_PER_PAGE,
        );

        $counts = $this->matchesRepository->countMatchesByStatusForTeams($teamIds);

        $events = [];
        foreach ($matches as $match) {
            $item = $this->formatEvent($match);
            if ($item['dateKey'] !== null) {
                $events[] = $item;
            }
        }

        usort(
            $events,
            static fn (array $a, array $b): int => ($a['sortTimestamp'] <=> $b['sortTimestamp']),
        );

        $tbdMatches = collect($tbdPaginator->items())
            ->map(fn (GameMatch $match): array => $this->formatEvent($match))
            ->values()
            ->all();

        $monthPrefix = $anchor->format('Y-m');
        $monthCount = collect($events)
            ->filter(static fn (array $ev): bool => str_starts_with((string) ($ev['dateKey'] ?? ''), $monthPrefix))
            ->count();

        return [
            'summary' => [
                'totalCount'     => $counts['total'],
                'scheduledCount' => $counts['total'] - $tbdPaginator->total(),
                'tbdCount'       => $tbdPaginator->total(),
                'liveCount'      => $counts['live'],
                'upcomingCount'  => $counts['upcoming'],
                'completedCount' => $counts['completed'],
                'monthCount'     => $monthCount,
            ],
            'window' => [
                'from'  => $from->toDateString(),
                'to'    => $to->toDateString(),
                'month' => $monthPrefix,
                'focus' => $anchor->toDateString(),
            ],
            'events'     => $events,
            'tbdMatches' => $tbdMatches,
            'tbdPagination' => [
                'current_page' => $tbdPaginator->currentPage(),
                'last_page'    => $tbdPaginator->lastPage(),
                'per_page'     => $tbdPaginator->perPage(),
                'total'        => $tbdPaginator->total(),
                'from'         => $tbdPaginator->firstItem(),
                'to'           => $tbdPaginator->lastItem(),
            ],
        ];
    }

    /**
     * @return array{0: Carbon, 1: Carbon}
     */
    private function resolveWindow(Carbon $anchor): array
    {
        // Cover the full month grid (leading/trailing days) so week/month views stay complete.
        $gridStart = $anchor->copy()->startOfMonth()->startOfWeek(Carbon::SUNDAY)->startOfDay();
        $gridEnd = $anchor->copy()->endOfMonth()->endOfWeek(Carbon::SATURDAY)->endOfDay();

        return [$gridStart, $gridEnd];
    }

    private function resolveAnchorDate(?string $focusDate): Carbon
    {
        if (is_string($focusDate) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $focusDate) === 1) {
            return Carbon::parse($focusDate)->startOfDay();
        }

        if (is_string($focusDate) && preg_match('/^\d{4}-\d{2}$/', $focusDate) === 1) {
            return Carbon::parse($focusDate.'-01')->startOfDay();
        }

        return now()->startOfDay();
    }

    /**
     * @return array<string, mixed>
     */
    private function formatEvent(GameMatch $match): array
    {
        $group      = $match->group;
        $round      = $group?->round;
        $stage      = $round?->stage;
        $tournament = $stage?->tournament;
        $scrimSession = $match->scrimSession;
        $scrimSeries = $scrimSession?->series;
        $isScrim = $match->isScrimMatch() && $scrimSeries !== null;
        $team       = $match->teams->first();
        $status     = $this->enumValue($match->status) ?? MatchStatus::Scheduled->value;
        $eventDate  = $match->scheduled_at
            ?? $scrimSession?->starts_at
            ?? $match->started_at
            ?? $match->ended_at;

        /** @var MatchResult|null $teamResult */
        $teamResult = $team !== null
            ? $match->results->first(static fn (MatchResult $row): bool => (int) $row->team_id === (int) $team->id)
            : $match->results->first();

        $matchName = $match->name ?: 'Match #'.($match->match_number ?? $match->id);
        $slotLabel = $scrimSession?->slotTemplate?->displayLabel()
            ?? (\App\Support\TimeDisplay::time($scrimSession?->starts_at) ?? 'Scrim Slot');

        return [
            'id'            => $match->id,
            'name'          => $matchName,
            'matchNumber'   => $match->match_number,
            'badgeLabel'    => 'M'.($match->match_number ?? $match->id),
            'map'           => $match->map ?: 'TBD',
            'status'        => $status,
            'isLive'        => $status === MatchStatus::Live->value,
            'isCompleted'   => $status === MatchStatus::Completed->value,
            'isScrim'       => $isScrim,
            'scheduledAt'   => $eventDate?->toIso8601String(),
            'dateKey'       => $eventDate?->format('Y-m-d'),
            'timeLabel'     => \App\Support\TimeDisplay::time($eventDate) ?? ($status === MatchStatus::Live->value ? 'LIVE' : 'TBD'),
            'scheduledLabel'=> \App\Support\TimeDisplay::dateTime($eventDate) ?? 'Schedule TBD',
            'sortTimestamp' => $eventDate?->timestamp ?? PHP_INT_MAX,
            'matchUrl'      => '/player/matches?match='.$match->id,
            'hierarchy'     => $isScrim ? [
                'stage' => 'Scrim',
                'round' => $scrimSession?->session_date?->format('M d, Y') ?? 'Session',
                'group' => $slotLabel,
            ] : [
                'stage' => $stage?->name ?? 'Stage',
                'round' => $round?->name ?? 'Round',
                'group' => $group?->name ?? 'Main Lobby',
            ],
            'team' => $team ? [
                'id'        => $team->id,
                'name'      => $team->name,
                'shortName' => $team->short_name,
                'slot'      => $team->pivot?->slot !== null ? (int) $team->pivot->slot : null,
                'lane'      => $team->pivot?->lane,
            ] : null,
            'tournament' => $tournament ? [
                'id'   => $tournament->id,
                'name' => $tournament->name,
                'slug' => $tournament->slug,
                'game' => $tournament->game?->name,
                'mode' => $this->enumValue($tournament->mode),
                'url'  => '/tournaments/'.$tournament->slug,
            ] : ($isScrim ? [
                'id'   => $scrimSeries->id,
                'name' => $scrimSeries->name,
                'slug' => $scrimSeries->slug,
                'game' => $scrimSeries->game?->name,
                'mode' => $this->enumValue($scrimSeries->mode),
                'url'  => '/scrims/'.$scrimSeries->slug,
                'type' => 'scrim',
            ] : null),
            'scorecard' => $status === MatchStatus::Completed->value && $teamResult !== null ? [
                'placement'   => $teamResult->rank !== null ? (int) $teamResult->rank : null,
                'kills'       => (int) ($teamResult->kills ?? $teamResult->finishes ?? 0),
                'totalPoints' => (int) $teamResult->total_points,
            ] : null,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function emptyPayload(?string $focusDate = null): array
    {
        $anchor = $this->resolveAnchorDate($focusDate);
        [$from, $to] = $this->resolveWindow($anchor);

        return [
            'summary' => [
                'totalCount'     => 0,
                'scheduledCount' => 0,
                'tbdCount'       => 0,
                'liveCount'      => 0,
                'upcomingCount'  => 0,
                'completedCount' => 0,
                'monthCount'     => 0,
            ],
            'window' => [
                'from'  => $from->toDateString(),
                'to'    => $to->toDateString(),
                'month' => $anchor->format('Y-m'),
                'focus' => $anchor->toDateString(),
            ],
            'events'     => [],
            'tbdMatches' => [],
            'tbdPagination' => [
                'current_page' => 1,
                'last_page'    => 1,
                'per_page'     => self::TBD_PER_PAGE,
                'total'        => 0,
                'from'         => null,
                'to'           => null,
            ],
        ];
    }

    private function enumValue(mixed $value): ?string
    {
        if ($value instanceof BackedEnum) {
            return (string) $value->value;
        }

        return is_string($value) ? $value : null;
    }
}
