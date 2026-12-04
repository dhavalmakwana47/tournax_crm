<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\OrganizerTournamentFilterDTO;
use App\Enums\StageStatus;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Http\Requests\Tournament\ListOrganizerTournamentsRequest;
use App\Models\Game;
use App\Models\Organization;
use App\Models\Stage;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\PlanQuotaService;
use App\Services\TournamentService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Validator;
use Inertia\Testing\AssertableInertia as Assert;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class OrganizerTournamentsListingTest extends TestCase
{
    public function test_filter_dto_normalizes_status_search_game_and_sort(): void
    {
        $default = OrganizerTournamentFilterDTO::fromArray([]);
        $this->assertNull($default->status);
        $this->assertNull($default->search);
        $this->assertNull($default->gameId);
        $this->assertSame('latest', $default->sort);

        $all = OrganizerTournamentFilterDTO::fromArray([
            'status'  => 'all',
            'search'  => '  Winter Cup  ',
            'game_id' => '4',
            'sort'    => 'capacity',
        ]);
        $this->assertNull($all->status);
        $this->assertSame('Winter Cup', $all->search);
        $this->assertSame(4, $all->gameId);
        $this->assertSame('capacity', $all->sort);

        $invalid = OrganizerTournamentFilterDTO::fromArray([
            'status'  => 'bogus',
            'game_id' => '-2',
            'sort'    => 'hack',
        ]);
        $this->assertNull($invalid->status);
        $this->assertNull($invalid->gameId);
        $this->assertSame('latest', $invalid->sort);
    }

    public function test_list_organizer_tournaments_request_validates_filters(): void
    {
        $rules = (new ListOrganizerTournamentsRequest())->rules();

        $valid = Validator::make([
            'status'  => 'live',
            'search'  => 'PMGC',
            'game_id' => 2,
            'sort'    => 'start_date',
        ], $rules);
        $this->assertFalse($valid->fails());

        $invalid = Validator::make([
            'status' => 'unknown',
            'sort'   => 'random',
        ], $rules);
        $this->assertTrue($invalid->fails());
        $this->assertArrayHasKey('status', $invalid->errors()->toArray());
        $this->assertArrayHasKey('sort', $invalid->errors()->toArray());
    }

    public function test_tournament_service_computes_status_counts_and_delegates_filtered_pagination(): void
    {
        $repo = Mockery::mock(TournamentRepositoryInterface::class);
        $repo->shouldReceive('countByUserGroupedByStatus')
            ->once()
            ->with(12)
            ->andReturn([
                'draft'     => 2,
                'published' => 3,
                'live'      => 1,
                'completed' => 4,
            ]);

        $filters = OrganizerTournamentFilterDTO::fromArray(['status' => 'published', 'sort' => 'name']);
        $paginator = new LengthAwarePaginator([], 0, 12);

        $repo->shouldReceive('paginateOrganizerFiltered')
            ->once()
            ->with(12, 12, $filters, ['settings', 'game', 'stages'])
            ->andReturn($paginator);

        $service = new TournamentService(
            $repo,
            new PlanQuotaService(Mockery::mock(PlanQuotaRepositoryInterface::class)),
        );

        $counts = $service->organizerStatusCounts(12);
        $this->assertSame(10, $counts['all']);
        $this->assertSame(1, $counts['live']);
        $this->assertSame(3, $counts['published']);

        $result = $service->listOrganizerFiltered(12, $filters);
        $this->assertSame($paginator, $result);
    }

    public function test_organizer_tournaments_index_renders_operational_columns_and_counts(): void
    {
        $organizer = new User([
            'name'  => 'Chennai Lead',
            'email' => 'lead@chennai.gg',
        ]);
        $organizer->id = 77;
        $organizer->setRelation('roles', new EloquentCollection());
        $organizer->setRelation('organization', new Organization(['name' => 'Chennai Esports']));

        $game = new Game(['name' => 'BGMI']);
        $game->id = 3;

        $tournament = new Tournament([
            'game_id'              => 3,
            'name'                 => 'PMGC Open Qualifiers',
            'slug'                 => 'pmgc-open-xyz',
            'mode'                 => TournamentMode::Squad,
            'tournament_type'      => TournamentType::BattleRoyale,
            'status'               => TournamentStatus::Published,
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'created_by'           => 77,
        ]);
        $tournament->id = 55;
        $tournament->tournament_teams_count = 11;
        $tournament->pending_requests_count = 3;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', new TournamentSetting([
            'registration_form_enabled' => true,
            'registration_start'        => now()->subDay(),
            'registration_end'          => now()->addDays(2),
        ]));
        $tournament->setRelation('stages', new EloquentCollection([
            new Stage(['status' => StageStatus::Completed]),
            new Stage(['status' => StageStatus::Pending]),
        ]));

        $this->withoutMiddleware(RoleMiddleware::class);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('paginateOrganizerFiltered')
            ->once()
            ->with(77, 12, Mockery::type(OrganizerTournamentFilterDTO::class), ['settings', 'game', 'stages'])
            ->andReturn(new LengthAwarePaginator([$tournament], 1, 12));
        $tournamentRepo->shouldReceive('countByUserGroupedByStatus')
            ->once()
            ->with(77)
            ->andReturn(['draft' => 1, 'published' => 2, 'live' => 1, 'completed' => 0]);

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('allActive')->once()->andReturn(new EloquentCollection([$game]));

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('countPendingByOrganizer')->andReturn(3);

        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);
        $this->app->instance(GameRepositoryInterface::class, $gameRepo);
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        $this->actingAs($organizer)
            ->get('/organizer/tournaments?status=published&search=PMGC&game_id=3&sort=capacity')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Organizer/Tournaments/Index')
                ->where('filters.status', 'published')
                ->where('filters.search', 'PMGC')
                ->where('filters.game_id', '3')
                ->where('filters.sort', 'capacity')
                ->where('statusCounts.all', 4)
                ->where('statusCounts.published', 2)
                ->has('games', 1)
                ->where('tournaments.data.0.name', 'PMGC Open Qualifiers')
                ->where('tournaments.data.0.game.name', 'BGMI')
                ->where('tournaments.data.0.pending_requests_count', 3)
                ->where('tournaments.data.0.registration.joined_teams_count', 11)
                ->where('tournaments.data.0.registration.is_open', true)
                ->where('tournaments.data.0.stages.total', 2)
                ->where('tournaments.data.0.stages.completed', 1)
            );
    }
}

