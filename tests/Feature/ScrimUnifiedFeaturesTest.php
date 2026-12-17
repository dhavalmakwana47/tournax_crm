<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Scrim\ImportScrimTeamsDTO;
use App\Enums\PollScope;
use App\Enums\PollStatus;
use App\Enums\PollVoterScope;
use App\Enums\ScrimSeriesStatus;
use App\Enums\TournamentMode;
use App\Http\Middleware\VerifyCsrfToken;
use App\Http\Requests\Tournament\SubmitMatchResultsRequest;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Organization;
use App\Models\OrganizationLink;
use App\Models\ScrimBooking;
use App\Models\ScrimSeries;
use App\Models\ScrimSession;
use App\Models\ScrimSlotTemplate;
use App\Models\Team;
use App\Models\TournamentPoll;
use App\Models\TournamentPollOption;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Repositories\Contracts\ScrimRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentPollRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\MatchResultService;
use App\Services\Player\PlayerNotificationService;
use App\Services\PublicScrimService;
use App\Services\Scrim\ScrimResultService;
use App\Services\Seo\SeoService;
use App\Services\Tournament\SpreadsheetWorkbookService;
use App\Services\Tournament\TeamExcelImportService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class ScrimUnifiedFeaturesTest extends TestCase
{
    public function test_organizer_match_result_controller_notifies_players_for_scrim_matches(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class, VerifyCsrfToken::class]);

        $user = new User(['name' => 'Org Owner', 'email' => 'org@tournax.gg']);
        $user->id = 10;
        $user->setRelation('roles', new EloquentCollection());

        $series = new ScrimSeries(['created_by' => 10, 'name' => 'Evening Scrims']);
        $series->id = 55;
        $session = new ScrimSession(['scrim_series_id' => 55, 'session_date' => Carbon::parse('2026-12-17')]);
        $session->id = 88;
        $session->setRelation('series', $series);

        $team = new Team(['name' => 'Alpha']);
        $team->id = 31;

        $match = new GameMatch([
            'scrim_session_id' => 88,
            'match_number'     => 1,
            'name'             => 'Scrim Match 1',
        ]);
        $match->id = 900;
        $match->setRelation('scrimSession', $session);
        $match->setRelation('teams', new EloquentCollection([$team]));

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findById')->once()->with(900)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $resultService = Mockery::mock(MatchResultService::class);
        $resultService->shouldReceive('submitResults')->once();
        $this->app->instance(MatchResultService::class, $resultService);

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $notifRepo->shouldReceive('resolveUserIdsForMatch')->once()->with($match)->andReturn([44, 45]);
        $notifRepo->shouldReceive('create')->twice()->andReturnUsing(fn (array $data) => new \App\Models\Notification($data));
        $this->app->instance(NotificationRepositoryInterface::class, $notifRepo);
        $this->app->instance(PlayerNotificationService::class, new PlayerNotificationService($notifRepo));

        $request = SubmitMatchResultsRequest::create('/organizer/matches/results', 'POST', [
            'match_id' => 900,
            'results'  => [['team_id' => 31, 'rank' => 1, 'kills' => 10]],
        ]);
        $request->setUserResolver(static fn () => $user);
        $request->setValidator(
            \Illuminate\Support\Facades\Validator::make($request->all(), ['match_id' => 'required', 'results' => 'required'])
        );

        $controller = $this->app->make(\App\Http\Controllers\OrganizerMatchResultController::class);
        $response = $controller->store($request);

        $this->assertTrue($response->isRedirect());
        $this->assertStringContainsString('/organizer/scrims/55', $response->getTargetUrl());
    }

    public function test_organizer_and_public_scrim_poll_workflow_and_authorization(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);

        $owner = new User(['name' => 'Scrim Owner', 'email' => 'owner@tournax.gg']);
        $owner->id = 12;
        $owner->setRelation('roles', new EloquentCollection());

        $intruder = new User(['name' => 'Other Org', 'email' => 'bad@tournax.gg']);
        $intruder->id = 99;
        $intruder->setRelation('roles', new EloquentCollection());

        $series = new ScrimSeries(['created_by' => 12, 'name' => 'PMCO Warmup Scrims', 'slug' => 'pmco-warmup']);
        $series->id = 70;

        $opt1 = new TournamentPollOption(['poll_id' => 301, 'label' => 'GodLike', 'votes_count' => 3]);
        $opt1->id = 11;
        $opt2 = new TournamentPollOption(['poll_id' => 301, 'label' => 'Soul', 'votes_count' => 2]);
        $opt2->id = 12;

        $poll = new TournamentPoll([
            'scrim_series_id' => 70,
            'created_by'      => 12,
            'title'           => 'Best Squad Today?',
            'scope'           => PollScope::Tournament,
            'voter_scope'     => PollVoterScope::Public,
            'allow_multiple'  => false,
            'status'          => PollStatus::Active,
        ]);
        $poll->id = 301;
        $poll->setRelation('options', new EloquentCollection([$opt1, $opt2]));

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('findById')->times(3)->with(70)->andReturn($series);
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $pollRepo = Mockery::mock(TournamentPollRepositoryInterface::class);
        $pollRepo->shouldReceive('createPollWithOptions')->once()->andReturn($poll);
        $pollRepo->shouldReceive('findByIdForScrimSeries')->times(3)->with(301, 70)->andReturn($poll);
        $pollRepo->shouldReceive('updateStatus')->once()->andReturnUsing(function () use ($poll): TournamentPoll {
            $poll->status = PollStatus::Closed;
            return $poll;
        });
        $pollRepo->shouldReceive('hasVoterVoted')->once()->andReturnFalse();
        $pollRepo->shouldReceive('findOptionsForPoll')->once()->with([11], 301)->andReturn(new EloquentCollection([$opt1]));
        $pollRepo->shouldReceive('recordVotes')->once();
        $this->app->instance(TournamentPollRepositoryInterface::class, $pollRepo);

        DB::shouldReceive('transaction')->twice()->andReturnUsing(static fn ($cb) => $cb());

        // Non-owner forbidden
        $this->actingAs($intruder)
            ->postJson('/organizer/scrims/70/polls', [
                'title'       => 'Unauthorized Poll',
                'scope'       => 'tournament',
                'voter_scope' => 'public',
                'options'     => [['label' => 'A'], ['label' => 'B']],
            ])
            ->assertForbidden();

        // Owner creates poll
        $this->actingAs($owner)
            ->postJson('/organizer/scrims/70/polls', [
                'title'       => 'Best Squad Today?',
                'scope'       => 'tournament',
                'voter_scope' => 'public',
                'options'     => [['label' => 'GodLike'], ['label' => 'Soul']],
            ])
            ->assertCreated()
            ->assertJsonPath('data.scope_label', 'Overall Series');

        // Public vote on active scrim poll
        $pollService = $this->app->make(\App\Services\TournamentPollService::class);
        $voteResult = $pollService->castScrimVote(
            $series,
            301,
            new \App\DTOs\Tournament\CastPollVoteDTO(userId: null, voterKey: 'guest:abc', optionIds: [11]),
        );
        $this->assertSame([11], $voteResult['user_voted_option_ids']);

        // Owner closes poll
        $this->actingAs($owner)
            ->patchJson('/organizer/scrims/70/polls/301/status', ['status' => 'closed'])
            ->assertOk()
            ->assertJsonPath('data.status', 'closed');
    }

    public function test_scrim_squad_excel_template_export_and_import_into_confirmed_bookings(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);

        $owner = new User(['name' => 'Scrim Host', 'email' => 'host@tournax.gg']);
        $owner->id = 14;
        $owner->setRelation('roles', new EloquentCollection());

        $series = new ScrimSeries([
            'created_by'           => 14,
            'name'                 => 'BGMI Night Scrims',
            'max_players_per_team' => 4,
            'max_teams_per_slot'   => 16,
        ]);
        $series->id = 60;

        $slot = new ScrimSlotTemplate(['label' => '9 PM Lobby', 'capacity' => 16]);
        $slot->id = 19;

        $session = new ScrimSession(['scrim_series_id' => 60, 'session_date' => Carbon::parse('2026-12-17')]);
        $session->id = 120;
        $session->setRelation('series', $series);
        $session->setRelation('slotTemplate', $slot);

        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('findById')->once()->with(60)->andReturn($series);
        $scrimRepo->shouldReceive('findSessionWithSeries')->once()->with(120)->andReturn($session);
        $scrimRepo->shouldReceive('getSessionBookingsWithPlayers')->once()->with(120)->andReturn(new EloquentCollection([
            tap(new ScrimBooking(), function ($b): void {
                $t = new Team(['name' => 'Team Soul', 'short_name' => 'SOUL', 'country' => 'IND']);
                $t->id = 5;
                $t->setRelation('players', new EloquentCollection([
                    new \App\Models\Player(['name' => 'Omega', 'game_uid' => '5511223344', 'role' => 'igl']),
                ]));
                $b->setRelation('team', $t);
            }),
        ]));
        $scrimRepo->shouldReceive('lockSessionForImport')->once()->with(120)->andReturn($session);
        $scrimRepo->shouldReceive('getRegisteredTeamNamesInSession')->once()->with(120)->andReturn([]);
        $scrimRepo->shouldReceive('getRegisteredGameUidsInSession')->once()->with(120)->andReturn([]);
        $scrimRepo->shouldReceive('nextAvailableSlotNumber')->once()->with(120)->andReturn(1);
        $scrimRepo->shouldReceive('createConfirmedBooking')->once()->withArgs(
            static fn (int $sid, int $tid, int $oid, int $slotNo, string $ref): bool =>
                $sid === 120 && $tid === 88 && $oid === 14 && $slotNo === 1 && str_starts_with($ref, 'SCR-')
        )->andReturn(new ScrimBooking());
        $this->app->instance(ScrimRepositoryInterface::class, $scrimRepo);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('create')->once()->andReturnUsing(function ($dto): Team {
            $t = new Team(['name' => $dto->name, 'short_name' => $dto->shortName, 'country' => $dto->country]);
            $t->id = 88;
            return $t;
        });
        $teamRepo->shouldReceive('addPlayer')->twice()->andReturn(new \App\Models\Player());
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        // 1. Download template
        $templateRes = $this->actingAs($owner)
            ->get('/organizer/scrims/60/teams/import-template');
        $templateRes->assertOk();

        // 2. Export existing slot squads
        $exportRes = $this->actingAs($owner)
            ->get('/organizer/scrims/sessions/120/teams/export');
        $exportRes->assertOk();

        // 3. Build an .xlsx spreadsheet via SpreadsheetWorkbookService and run importForScrimSession
        $workbookService = new SpreadsheetWorkbookService();
        $tmpPath = $workbookService->writeXlsx(
            'scrim-import-',
            ['team_name', 'short_name', 'country', 'player_name', 'game_uid', 'role'],
            [
                ['Revenant', 'RNT', 'IND', 'Sensei', '5123456789', 'igl'],
                ['Revenant', 'RNT', 'IND', 'Fierce', '5123456790', 'fragger'],
            ],
        );

        $uploadedFile = new UploadedFile($tmpPath, 'scrim-squads.xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);

        DB::shouldReceive('transaction')->once()->andReturnUsing(static fn ($cb) => $cb());

        $service = new TeamExcelImportService(
            $tournamentRepo,
            $teamRepo,
            $workbookService,
            $scrimRepo,
        );

        $result = $service->importForScrimSession(new ImportScrimTeamsDTO(
            seriesId:    60,
            sessionId:   120,
            organizerId: 14,
            file:        $uploadedFile,
        ));

        @unlink($tmpPath);

        $this->assertSame(1, $result['teams_created']);
        $this->assertSame(2, $result['players_created']);
        $this->assertSame(1, $result['report']['succeeded']);
    }

    public function test_scrim_cumulative_series_standings_and_public_seo_metadata(): void
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $org = new Organization(['name' => 'Chennai Esports', 'contact_email' => 'ops@chennaiesports.in', 'description' => 'Daily competitive scrims']);
        $org->setRelation('links', new EloquentCollection([new OrganizationLink(['title' => 'Discord', 'url' => 'https://discord.gg/test'])]));
        $creator = new User(['name' => 'Admin']);
        $creator->setRelation('organization', $org);

        $series = new ScrimSeries([
            'name'                 => 'Weekend Grind Scrims',
            'slug'                 => 'weekend-grind-scrims',
            'description'          => 'Daily competitive BGMI practice rooms.',
            'mode'                 => TournamentMode::Squad,
            'status'               => ScrimSeriesStatus::Active,
            'max_teams_per_slot'   => 18,
            'max_players_per_team' => 4,
            'start_date'           => Carbon::parse('2026-12-01'),
            'end_date'             => Carbon::parse('2026-12-31'),
        ]);
        $series->id = 77;
        $series->setRelation('game', $game);
        $series->setRelation('creator', $creator);

        $session = new ScrimSession(['scrim_series_id' => 77, 'session_date' => Carbon::parse('2026-12-17')]);
        $session->id = 501;
        $session->setRelation('slotTemplate', new ScrimSlotTemplate(['label' => '8 PM Slot']));

        // Verify cumulative standings calculation
        $scrimRepo = Mockery::mock(ScrimRepositoryInterface::class);
        $scrimRepo->shouldReceive('getCumulativeStandings')
            ->once()
            ->with(77, Mockery::any(), Mockery::any())
            ->andReturn(collect([
                (object) [
                    'team_id'          => 10,
                    'team_name'        => 'GodLike',
                    'short_name'       => 'GODL',
                    'country'          => 'IND',
                    'matches_played'   => 6,
                    'sessions_played'  => 2,
                    'wins'             => 2,
                    'total_kills'      => 34,
                    'placement_points' => 28,
                    'kill_points'      => 34,
                    'total_points'     => 62,
                ],
            ]));

        $notifRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $resultService = new ScrimResultService(new PlayerNotificationService($notifRepo), $scrimRepo);

        $standings = $resultService->getCumulativeStandingsPayload($series, '7d');
        $this->assertSame('7d', $standings['period']);
        $this->assertCount(1, $standings['rows']);
        $this->assertSame(1, $standings['rows'][0]['rank']);
        $this->assertSame(62, $standings['rows'][0]['points']);
        $this->assertSame(2, $standings['rows'][0]['sessions_played']);

        // Verify SEO metadata helpers for Scrim Detail, Leaderboard, and Registration
        $seo = new SeoService();
        $detailSeo = $seo->forScrimDetail($series);
        $boardSeo = $seo->forScrimLeaderboard($series, $session);
        $regSeo = $seo->forScrimRegistration($series);

        $this->assertStringContainsString('Weekend Grind Scrims', $detailSeo['title']);
        $this->assertSame('SportsEvent', $detailSeo['schema']['@type']);
        $this->assertStringEndsWith('/scrims/weekend-grind-scrims', $detailSeo['canonical']);
        $this->assertStringContainsString('8 PM Slot', $boardSeo['title']);
        $this->assertStringEndsWith('/scrims/weekend-grind-scrims/register', $regSeo['canonical']);
    }
}
