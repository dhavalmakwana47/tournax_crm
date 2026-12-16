<?php

declare(strict_types=1);

namespace App\Services\Player;

use App\Enums\MatchStatus;
use App\Models\GameMatch;
use App\Models\MatchResult;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use BackedEnum;

final readonly class PlayerCalendarService
{
    public function __construct(
        private PlayerMatchesRepositoryInterface $matchesRepository,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function buildCalendar(int $userId): array
    {
        $teamIds = $this->matchesRepository->getTeamIdsForUser($userId);

        if ($teamIds === []) {
            return $this->emptyPayload();
        }

        $matches = $this->matchesRepository->getMatchesForTeams($teamIds, 200);

        $events     = [];
        $tbdMatches = [];
        $liveCount  = 0;
        $upcoming   = 0;
        $completed  = 0;

        foreach ($matches as $match) {
            $item   = $this->formatEvent($match);
            $status = $item['status'];

            if ($status === MatchStatus::Live->value) {
                $liveCount++;
            } elseif ($status === MatchStatus::Completed->value) {
                $completed++;
            } else {
                $upcoming++;
            }

            if ($item['dateKey'] !== null) {
                $events[] = $item;
            } else {
                $tbdMatches[] = $item;
            }
        }

        usort(
            $events,
            static fn (array $a, array $b): int => ($a['sortTimestamp'] <=> $b['sortTimestamp']),
        );

        return [
            'summary' => [
                'totalCount'     => count($events) + count($tbdMatches),
                'scheduledCount' => count($events),
                'tbdCount'       => count($tbdMatches),
                'liveCount'      => $liveCount,
                'upcomingCount'  => $upcoming,
                'completedCount' => $completed,
            ],
            'events'     => $events,
            'tbdMatches' => $tbdMatches,
        ];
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
    private function emptyPayload(): array
    {
        return [
            'summary' => [
                'totalCount'     => 0,
                'scheduledCount' => 0,
                'tbdCount'       => 0,
                'liveCount'      => 0,
                'upcomingCount'  => 0,
                'completedCount' => 0,
            ],
            'events'     => [],
            'tbdMatches' => [],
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

