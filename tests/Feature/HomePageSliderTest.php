<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\ScrimSeriesStatus;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\ScrimSeries;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Tests\TestCase;

class HomePageSliderTest extends TestCase
{
    public function test_home_page_requests_five_recent_tournaments_and_two_recent_scrims(): void
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 1;

        $organizer = new User(['name' => 'TournaX Org']);
        $organizer->id = 10;
        $organizer->setRelation('organization', null);

        $tournaments = new EloquentCollection(
            collect(range(1, 5))->map(function (int $i) use ($game, $organizer): Tournament {
                $tournament = new Tournament([
                    'name' => "Tournament {$i}",
                    'slug' => "tournament-{$i}",
                    'description' => "Description {$i}",
                    'mode' => TournamentMode::Squad,
                    'status' => $i === 1 ? TournamentStatus::Live : TournamentStatus::Published,
                    'max_teams' => 20,
                    'max_players_per_team' => 4,
                    'start_date' => now()->addDays($i),
                ]);
                $tournament->id = $i;
                $tournament->tournament_teams_count = 10;
                $tournament->stages_count = 2;
                $tournament->setRelation('game', $game);
                $tournament->setRelation('settings', new TournamentSetting([
                    'registration_form_enabled' => true,
                    'check_in_enabled' => false,
                ]));
                $tournament->setRelation('creator', $organizer);

                return $tournament;
            })->all(),
        );

        $scrims = new EloquentCollection(
            collect(range(1, 2))->map(function (int $i) use ($game, $organizer): ScrimSeries {
                $series = new ScrimSeries([
                    'name' => "Scrim Series {$i}",
                    'slug' => "scrim-series-{$i}",
                    'description' => "Daily lobby {$i}",
                    'mode' => TournamentMode::Squad,
                    'status' => ScrimSeriesStatus::Active,
                    'max_teams_per_slot' => 20,
                    'max_players_per_team' => 4,
                    'matches_per_session' => 3,
                ]);
                $series->id = $i;
                $series->open_sessions_count = 2;
                $series->setRelation('game', $game);
                $series->setRelation('creator', $organizer);
                $series->setRelation('slotTemplates', new EloquentCollection());

                return $series;
            })->all(),
        );

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('getRecentPublicShowcase')
            ->once()
            ->with(
                [
                    TournamentStatus::Published->value,
                    TournamentStatus::Live->value,
                    TournamentStatus::Completed->value,
                ],
                5,
            )
            ->andReturn($tournaments);

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('getRecentPublicShowcase')
            ->once()
            ->with(2)
            ->andReturn($scrims);

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);
        $this->app->instance(GameRepositoryInterface::class, Mockery::mock(GameRepositoryInterface::class));

        $this->get('/')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Welcome')
                ->has('recentTournaments', 5)
                ->has('recentScrims', 2)
                ->where('recentTournaments.0.slug', 'tournament-1')
                ->where('recentTournaments.0.status', 'live')
                ->where('recentScrims.0.slug', 'scrim-series-1')
                ->where('recentScrims.0.open_sessions_count', 2));
    }
}

