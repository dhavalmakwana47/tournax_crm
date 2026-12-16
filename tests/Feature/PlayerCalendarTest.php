<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\MatchStatus;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\MatchResult;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\PlayerMatchesRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class PlayerCalendarTest extends TestCase
{
    public function test_guests_and_non_players_cannot_access_player_calendar(): void
    {
        $this->get('/player/calendar')->assertRedirect(route('portal.login'));

        $organizer = new class extends User {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $organizer->id = 91;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)->get('/player/calendar')->assertForbidden();
    }

    public function test_player_calendar_renders_scheduled_live_completed_and_tbd_matches(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'player@tournax.test']);
        $user->id = 42;
        $user->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament([
            'name'   => 'BGMI Winter Series',
            'slug'   => 'bgmi-winter-series',
            'status' => TournamentStatus::Live,
            'mode'   => TournamentMode::Squad,
        ]);
        $tournament->id = 55;
        $tournament->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $stage = new Stage(['name' => 'League Stage']);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['name' => 'Round 1']);
        $round->setRelation('stage', $stage);
        $group = new Group(['id' => 9, 'name' => 'Group Alpha']);
        $group->id = 9;
        $group->setRelation('round', $round);

        $team = new Team(['name' => 'Team Apex', 'short_name' => 'APX']);
        $team->id = 10;
        $team->setRelation('pivot', (object) ['slot' => 5, 'lane' => 'North']);

        $scheduledMatch = new GameMatch([
            'match_number' => 2,
            'name'         => 'Erangel Qualifier',
            'map'          => 'Erangel',
            'status'       => MatchStatus::Scheduled,
            'scheduled_at' => Carbon::parse('2026-12-18 18:30:00'),
        ]);
        $scheduledMatch->id = 301;
        $scheduledMatch->setRelation('group', $group);
        $scheduledMatch->setRelation('teams', new EloquentCollection([$team]));
        $scheduledMatch->setRelation('results', new EloquentCollection());

        $completedMatch = new GameMatch([
            'match_number' => 1,
            'name'         => 'Miramar Opener',
            'map'          => 'Miramar',
            'status'       => MatchStatus::Completed,
            'scheduled_at' => Carbon::parse('2026-12-14 15:00:00'),
        ]);
        $completedMatch->id = 300;
        $completedMatch->setRelation('group', $group);
        $completedMatch->setRelation('teams', new EloquentCollection([$team]));
        $resultRow = new MatchResult([
            'match_id'     => 300,
            'team_id'      => 10,
            'rank'         => 2,
            'kills'        => 9,
            'total_points' => 15,
        ]);
        $completedMatch->setRelation('results', new EloquentCollection([$resultRow]));

        $tbdMatch = new GameMatch([
            'match_number' => 3,
            'name'         => 'Sanhok Tiebreaker',
            'map'          => 'Sanhok',
            'status'       => MatchStatus::Scheduled,
            'scheduled_at' => null,
        ]);
        $tbdMatch->id = 302;
        $tbdMatch->setRelation('group', $group);
        $tbdMatch->setRelation('teams', new EloquentCollection([$team]));
        $tbdMatch->setRelation('results', new EloquentCollection());

        $repo = Mockery::mock(PlayerMatchesRepositoryInterface::class);
        $repo->shouldReceive('getTeamIdsForUser')->once()->with(42)->andReturn([10]);
        $repo->shouldReceive('getMatchesForTeamsBetween')
            ->once()
            ->andReturn(new EloquentCollection([$scheduledMatch, $completedMatch]));
        $repo->shouldReceive('paginateUnscheduledMatchesForTeams')
            ->once()
            ->andReturn(new \Illuminate\Pagination\LengthAwarePaginator([$tbdMatch], 1, 10, 1));
        $repo->shouldReceive('countMatchesByStatusForTeams')
            ->once()
            ->with([10])
            ->andReturn(['live' => 0, 'upcoming' => 2, 'completed' => 1, 'total' => 3]);
        $repo->shouldReceive('countLiveMatchesForUser')->zeroOrMoreTimes()->with(42)->andReturn(0);

        $this->app->instance(PlayerMatchesRepositoryInterface::class, $repo);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->get('/player/calendar?date=2026-12-18')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Player/Calendar')
                ->where('initialDate', '2026-12-18')
                ->where('calendar.summary.totalCount', 3)
                ->where('calendar.summary.tbdCount', 1)
                ->where('calendar.summary.upcomingCount', 2)
                ->where('calendar.summary.completedCount', 1)
                ->where('calendar.events.0.id', 300)
                ->where('calendar.events.0.dateKey', '2026-12-14')
                ->where('calendar.events.0.scorecard.placement', 2)
                ->where('calendar.events.1.id', 301)
                ->where('calendar.events.1.dateKey', '2026-12-18')
                ->where('calendar.events.1.badgeLabel', 'M2')
                ->where('calendar.tbdMatches.0.id', 302)
            );
    }
}
