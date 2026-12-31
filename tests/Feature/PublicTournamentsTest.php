<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tournament\GetTournamentLeaderboardsAction;
use App\Actions\Tournament\GetTournamentPlayerLeaderboardsAction;
use App\DTOs\Public\PublicTournamentFilterDTO;
use App\Enums\MatchStatus;
use App\Enums\PlayerRole;
use App\Enums\RoundStatus;
use App\Enums\StageStatus;
use App\Enums\StageType;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Enums\TournamentType;
use App\Http\Requests\Public\ListPublicTournamentsRequest;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Organization;
use App\Models\Player;
use App\Models\PointSystem;
use App\Models\PointSystemRule;
use App\Models\QualificationRule;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\PublicTournamentService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class PublicTournamentsTest extends TestCase
{
    public function test_public_tournament_filter_dto_defaults_to_published_and_never_accepts_draft(): void
    {
        $default = PublicTournamentFilterDTO::fromArray([]);
        $this->assertSame(TournamentStatus::Published->value, $default->status);

        $live = PublicTournamentFilterDTO::fromArray(['status' => 'live', 'search' => '  BGMI  ', 'game_id' => '3']);
        $this->assertSame(TournamentStatus::Live->value, $live->status);
        $this->assertSame('BGMI', $live->search);
        $this->assertSame(3, $live->gameId);

        $completed = PublicTournamentFilterDTO::fromArray(['status' => 'completed']);
        $this->assertSame(TournamentStatus::Completed->value, $completed->status);

        $all = PublicTournamentFilterDTO::fromArray(['status' => 'all']);
        $this->assertSame('all', $all->status);

        $draftFallback = PublicTournamentFilterDTO::fromArray(['status' => 'draft']);
        $this->assertSame(TournamentStatus::Published->value, $draftFallback->status);
    }

    public function test_list_public_tournaments_request_rejects_draft_and_allows_public_statuses(): void
    {
        $rules = (new ListPublicTournamentsRequest())->rules();

        foreach (['published', 'live', 'completed', 'all'] as $validStatus) {
            $validator = Validator::make(['status' => $validStatus], $rules);
            $this->assertFalse($validator->fails(), "Expected status '{$validStatus}' to pass validation.");
        }

        $draftValidator = Validator::make(['status' => 'draft'], $rules);
        $this->assertTrue($draftValidator->fails());
        $this->assertArrayHasKey('status', $draftValidator->errors()->toArray());
    }

    public function test_public_tournament_service_passes_published_default_and_handles_all_status_filter(): void
    {
        $allowed = ['published', 'live', 'completed'];
        $emptyPaginator = new LengthAwarePaginator([], 0, 12);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginatePublicShowcase')
            ->once()
            ->with(12, $allowed, 'published', null, null)
            ->andReturn($emptyPaginator);
        $tournamentRepo->shouldReceive('paginatePublicShowcase')
            ->once()
            ->with(12, $allowed, null, 'Series', 2)
            ->andReturn($emptyPaginator);
        $tournamentRepo->shouldReceive('countPublicByStatus')
            ->twice()
            ->with($allowed)
            ->andReturn(['published' => 3, 'live' => 1, 'completed' => 5, 'all' => 9]);

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('allActive')
            ->twice()
            ->andReturn(new EloquentCollection());

        $service = new PublicTournamentService($tournamentRepo, $gameRepo);

        $defaultData = $service->getShowcaseData(PublicTournamentFilterDTO::fromArray([]));
        $this->assertSame(3, $defaultData['counts']['published']);

        $allData = $service->getShowcaseData(PublicTournamentFilterDTO::fromArray([
            'status' => 'all',
            'search' => 'Series',
            'game_id' => 2,
        ]));
        $this->assertSame(9, $allData['counts']['all']);
    }

    public function test_public_tournaments_page_renders_with_default_published_filter_and_supports_status_filtering(): void
    {
        $allowed = ['published', 'live', 'completed'];
        $emptyPaginator = new LengthAwarePaginator([], 0, 12);
        $counts = ['published' => 4, 'live' => 2, 'completed' => 7, 'all' => 13];

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginatePublicShowcase')
            ->once()
            ->with(12, $allowed, 'published', null, null)
            ->andReturn($emptyPaginator);
        $tournamentRepo->shouldReceive('paginatePublicShowcase')
            ->once()
            ->with(12, $allowed, 'live', null, null)
            ->andReturn($emptyPaginator);
        $tournamentRepo->shouldReceive('countPublicByStatus')
            ->twice()
            ->with($allowed)
            ->andReturn($counts);

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('allActive')
            ->twice()
            ->andReturn(new EloquentCollection());

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(GameRepositoryInterface::class, $gameRepo);

        $defaultResponse = $this->get('/tournaments');
        $defaultResponse->assertOk();
        $defaultResponse->assertInertia(fn ($page) => $page
            ->component('Tournaments/Index')
            ->where('filters.status', 'published')
            ->where('counts.published', 4)
            ->where('counts.live', 2)
            ->where('counts.completed', 7)
        );

        $liveResponse = $this->get('/tournaments?status=live');
        $liveResponse->assertOk();
        $liveResponse->assertInertia(fn ($page) => $page
            ->component('Tournaments/Index')
            ->where('filters.status', 'live')
        );
    }

    public function test_public_tournament_details_page_exposes_official_leaderboards_format_and_participants_without_pusher(): void
    {
        $allowed = ['published', 'live', 'completed'];

        $organization = new Organization([
            'name'          => 'TournaX Prime',
            'contact_email' => 'hello@tournax.gg',
            'description'   => 'Official BGMI circuit host.',
        ]);
        $organization->setRelation('links', new EloquentCollection());

        $creator = new User(['name' => 'Organizer Host']);
        $creator->setRelation('organization', $organization);

        $game = new Game(['name' => 'BGMI']);
        $game->id = 1;

        $player = new Player(['name' => 'ScoutOP', 'role' => PlayerRole::IGL]);
        $player->id = 101;
        $team = new Team(['name' => 'Team 4TRO', 'short_name' => '4TRO', 'country' => 'IN']);
        $team->id = 55;
        $team->setRelation('players', new EloquentCollection([$player]));

        $tournamentTeam = new TournamentTeam(['seed' => 1, 'status' => TournamentTeamStatus::Approved]);
        $tournamentTeam->setRelation('team', $team);

        $psRule = new PointSystemRule(['placement' => 1, 'placement_points' => 10]);
        $pointSystem = new PointSystem(['name' => '10-Point BGMI', 'kill_point' => 1]);
        $pointSystem->setRelation('rules', new EloquentCollection([$psRule]));

        $match = new GameMatch(['match_number' => 1, 'name' => 'Match 1', 'map' => 'Erangel', 'status' => MatchStatus::Scheduled]);
        $match->id = 301;

        $groupTeam = clone $team;
        $groupTeam->setRelation('pivot', (object) ['seed' => 3]);

        $group = new Group(['name' => 'Group A', 'display_order' => 1]);
        $group->id = 201;
        $group->setRelation('teams', new EloquentCollection([$groupTeam]));
        $group->setRelation('matches', new EloquentCollection([$match]));
        $group->setRelation('pointSystems', new EloquentCollection([$pointSystem]));

        $round = new Round(['name' => 'Round 1', 'round_number' => 1, 'number_of_groups' => 1, 'status' => RoundStatus::Pending]);
        $round->id = 151;
        $round->setRelation('groups', new EloquentCollection([$group]));

        $toStage = new Stage(['name' => 'Grand Finals']);
        $qualRule = new QualificationRule(['top_n' => 8]);
        $qualRule->id = 71;
        $qualRule->setRelation('toStage', $toStage);

        $stage = new Stage(['name' => 'Group Stage', 'stage_type' => StageType::Qualifier, 'order' => 1, 'status' => StageStatus::Active]);
        $stage->id = 51;
        $stage->setRelation('rounds', new EloquentCollection([$round]));
        $stage->setRelation('qualificationRulesFrom', new EloquentCollection([$qualRule]));

        $tournament = new Tournament([
            'name'                 => 'TournaX Winter Cup',
            'slug'                 => 'tournax-winter-cup',
            'status'               => TournamentStatus::Published,
            'mode'                 => TournamentMode::Squad,
            'tournament_type'      => TournamentType::BattleRoyale,
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'obs_token'            => 'secret-token-should-not-leak',
        ]);
        $tournament->id = 10;
        $tournament->tournament_teams_count = 1;
        $tournament->stages_count = 1;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', new TournamentSetting(['check_in_enabled' => true]));
        $tournament->setRelation('creator', $creator);
        $tournament->setRelation('tournamentTeams', new EloquentCollection([$tournamentTeam]));
        $tournament->setRelation('stages', new EloquentCollection([$stage]));

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicShowcaseBySlug')
            ->once()
            ->with('tournax-winter-cup', $allowed)
            ->andReturn($tournament);
        $tournamentRepo->shouldReceive('findPublicShowcaseBySlug')
            ->once()
            ->with('hidden-draft-cup', $allowed)
            ->andThrow(new ModelNotFoundException());
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $leaderboardsAction = Mockery::mock(GetTournamentLeaderboardsAction::class);
        $leaderboardsAction->shouldReceive('handle')
            ->once()
            ->with($tournament)
            ->andReturn([
                'tournament' => [
                    ['rank' => 1, 'team_id' => 55, 'team_name' => 'Team 4TRO', 'points' => 25, 'kills' => 10, 'placement_points' => 15, 'wins' => 1, 'matches' => 1],
                ],
                'stages'  => ['51' => []],
                'rounds'  => ['151' => []],
                'groups'  => ['201' => []],
                'matches' => ['301' => []],
            ]);
        $this->app->instance(GetTournamentLeaderboardsAction::class, $leaderboardsAction);

        $playerLeaderboardsAction = Mockery::mock(GetTournamentPlayerLeaderboardsAction::class);
        $playerLeaderboardsAction->shouldReceive('handle')
            ->once()
            ->with($tournament)
            ->andReturn(['tournament' => [], 'stages' => [], 'rounds' => [], 'groups' => [], 'matches' => []]);
        $this->app->instance(GetTournamentPlayerLeaderboardsAction::class, $playerLeaderboardsAction);

        $response = $this->get('/tournaments/tournax-winter-cup');
        $response->assertOk();
        $response->assertInertia(fn ($page) => $page
            ->component('Tournaments/Show')
            ->where('tournament.name', 'TournaX Winter Cup')
            ->missing('tournament.obs_token')
            ->missing('pusherConfig')
            ->missing('initialStandings')
            ->where('tournament.participants.0.name', 'Team 4TRO')
            ->where('tournament.participants.0.players.0.name', 'ScoutOP')
            ->where('tournament.stages.0.name', 'Group Stage')
            ->where('tournament.stages.0.qualification_rules.0.top_n', 8)
            ->where('tournament.stages.0.rounds.0.groups.0.teams.0.name', 'Team 4TRO')
            ->where('tournament.stages.0.rounds.0.groups.0.teams.0.seed', 3)
            ->where('tournament.stages.0.rounds.0.groups.0.point_system.name', '10-Point BGMI')
            ->where('leaderboards.tournament.0.team_name', 'Team 4TRO')
            ->where('leaderboards.tournament.0.points', 25)
        );

        $this->get('/tournaments/hidden-draft-cup')->assertNotFound();
    }
}
