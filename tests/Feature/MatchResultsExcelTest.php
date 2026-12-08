<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\ImportMatchResultsDTO;
use App\DTOs\SubmitMatchResultsDTO;
use App\Enums\RoleEnum;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Http\Requests\Tournament\ImportMatchResultsRequest;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\MatchResult;
use App\Models\Player;
use App\Models\PlayerResult;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\NotificationRepositoryInterface;
use App\Services\MatchResultService;
use App\Services\Player\PlayerNotificationService;
use App\Services\Tournament\MatchResultsExcelService;
use App\Services\Tournament\SpreadsheetWorkbookService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Mockery;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class MatchResultsExcelTest extends TestCase
{
    private function fakeOrganizer(int $id = 10): User
    {
        $user = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };

        $user->id    = $id;
        $user->name  = 'Org Owner';
        $user->email = 'org@tournax.gg';

        return $user;
    }

    private function buildMatchGraph(int $matchId = 55, int $ownerId = 10): GameMatch
    {
        $tournament     = new Tournament(['name' => 'Pro Invitational', 'created_by' => $ownerId]);
        $tournament->id = 44;

        $stage     = new Stage(['name' => 'Finals', 'tournament_id' => 44]);
        $stage->id = 3;
        $stage->setRelation('tournament', $tournament);

        $round     = new Round(['name' => 'Grand Finals', 'stage_id' => 3]);
        $round->id = 12;
        $round->setRelation('stage', $stage);

        $playerA1     = new Player(['name' => 'Alpha_IGL', 'game_uid' => '5123456701']);
        $playerA1->id = 1001;
        $playerA2     = new Player(['name' => 'Alpha_Frag', 'game_uid' => '5123456702']);
        $playerA2->id = 1002;

        $teamAlpha     = new Team(['name' => 'Alpha Warriors', 'short_name' => 'ALPH']);
        $teamAlpha->id = 101;
        $teamAlpha->setRelation('pivot', (object) ['slot' => 1]);
        $teamAlpha->setRelation('players', new EloquentCollection([$playerA1, $playerA2]));

        $playerB1     = new Player(['name' => 'Apex_Sniper', 'game_uid' => '5223456701']);
        $playerB1->id = 2001;

        $teamApex     = new Team(['name' => 'Apex Legends', 'short_name' => 'APEX']);
        $teamApex->id = 102;
        $teamApex->setRelation('pivot', (object) ['slot' => 2]);
        $teamApex->setRelation('players', new EloquentCollection([$playerB1]));

        $group     = new Group(['name' => 'Lobby A', 'round_id' => 12]);
        $group->id = 201;
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$teamAlpha, $teamApex]));

        $match               = new GameMatch(['match_number' => 1, 'name' => 'Match 1', 'group_id' => 201]);
        $match->id           = $matchId;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$teamAlpha, $teamApex]));
        $match->setRelation('results', new EloquentCollection());
        $match->setRelation('playerResults', new EloquentCollection());

        return $match;
    }

    /**
     * @param list<list<string>> $teamRows
     * @param list<list<string>> $playerRows
     */
    private function makeTwoSheetUploadedFile(array $teamRows, array $playerRows): UploadedFile
    {
        /** @var SpreadsheetWorkbookService $wb */
        $wb   = $this->app->make(SpreadsheetWorkbookService::class);
        $path = $wb->writeMultiSheetXlsx('test-match-res-', [
            ['name' => 'Team Results', 'header' => ['team_name', 'rank', 'kills', 'bonus_points', 'penalty_points', 'survival_time'], 'rows' => $teamRows],
            ['name' => 'Player Results', 'header' => ['team_name', 'player_name', 'game_uid', 'kills', 'assists', 'damage', 'headshots', 'revives', 'healing', 'survival_time', 'finishes'], 'rows' => $playerRows],
        ]);

        return new UploadedFile(
            $path,
            'match-results.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    /**
     * @return array<string, list<list<string>>>
     */
    private function readAllXlsxSheets(string $path): array
    {
        $sheets = [];
        $reader = new XlsxReader();
        $reader->open($path);
        foreach ($reader->getSheetIterator() as $sheet) {
            $rows = [];
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            $sheets[$sheet->getName()] = $rows;
        }
        $reader->close();

        return $sheets;
    }

    public function test_guests_are_redirected_from_match_result_excel_routes(): void
    {
        $this->get('/organizer/matches/1/results/import-template')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->get('/organizer/matches/1/results/export')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->post('/organizer/matches/results/import', [])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_non_owner_organizer_is_forbidden_from_match_result_template_and_export(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $otherOrganizer = $this->fakeOrganizer(99);
        $match          = $this->buildMatchGraph(matchId: 55, ownerId: 10);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->twice()->with(55)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $this->actingAs($otherOrganizer)
            ->get('/organizer/matches/55/results/import-template')
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get('/organizer/matches/55/results/export')
            ->assertForbidden();
    }

    public function test_sample_workbook_contains_two_sheets_prefilled_with_slotted_teams_and_players(): void
    {
        $match = $this->buildMatchGraph();

        /** @var MatchResultsExcelService $service */
        $service  = $this->app->make(MatchResultsExcelService::class);
        $xlsxPath = $service->generateSampleWorkbook($match);

        $sheets = $this->readAllXlsxSheets($xlsxPath);
        @unlink($xlsxPath);

        $this->assertArrayHasKey('Team Results', $sheets);
        $this->assertArrayHasKey('Player Results', $sheets);

        $this->assertSame([
            ['team_name', 'rank', 'kills', 'bonus_points', 'penalty_points', 'survival_time'],
            ['Alpha Warriors', '', '', '', '', ''],
            ['Apex Legends', '', '', '', '', ''],
        ], $sheets['Team Results']);

        $this->assertSame([
            ['team_name', 'player_name', 'game_uid', 'kills', 'assists', 'damage', 'headshots', 'revives', 'healing', 'survival_time', 'finishes'],
            ['Alpha Warriors', 'Alpha_IGL', '5123456701', '', '', '', '', '', '', '', ''],
            ['Alpha Warriors', 'Alpha_Frag', '5123456702', '', '', '', '', '', '', '', ''],
            ['Apex Legends', 'Apex_Sniper', '5223456701', '', '', '', '', '', '', '', ''],
        ], $sheets['Player Results']);
    }

    public function test_export_writes_two_sheets_ordered_by_rank_and_streams_download(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $organizer = $this->fakeOrganizer(10);
        $match     = $this->buildMatchGraph(matchId: 55, ownerId: 10);
        $teamAlpha = $match->teams[0];
        $teamApex  = $match->teams[1];

        $mrApex = new MatchResult(['match_id' => 55, 'team_id' => 102, 'rank' => 1, 'kills' => 6, 'bonus_points' => 2, 'penalty_points' => 0, 'survival_time' => 1620]);
        $mrApex->setRelation('team', $teamApex);
        $mrAlpha = new MatchResult(['match_id' => 55, 'team_id' => 101, 'rank' => 2, 'kills' => 9, 'bonus_points' => 0, 'penalty_points' => 1, 'survival_time' => 1510]);
        $mrAlpha->setRelation('team', $teamAlpha);
        $match->setRelation('results', new EloquentCollection([$mrAlpha, $mrApex]));

        $prAlpha1 = new PlayerResult(['match_id' => 55, 'team_id' => 101, 'player_id' => 1001, 'kills' => 5, 'assists' => 2, 'damage' => 700, 'headshots' => 2, 'revives' => 1, 'healing' => 100, 'survival_time' => 1510, 'finishes' => 5]);
        $prAlpha1->setRelation('team', $teamAlpha);
        $prAlpha1->setRelation('player', $teamAlpha->players[0]);

        $prApex1 = new PlayerResult(['match_id' => 55, 'team_id' => 102, 'player_id' => 2001, 'kills' => 6, 'assists' => 1, 'damage' => 890, 'headshots' => 3, 'revives' => 0, 'healing' => 50, 'survival_time' => 1620, 'finishes' => 6]);
        $prApex1->setRelation('team', $teamApex);
        $prApex1->setRelation('player', $teamApex->players[0]);

        $match->setRelation('playerResults', new EloquentCollection([$prAlpha1, $prApex1]));

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        /** @var MatchResultsExcelService $service */
        $service  = $this->app->make(MatchResultsExcelService::class);
        $xlsxPath = $service->exportMatchResultsWorkbook($match);

        $sheets = $this->readAllXlsxSheets($xlsxPath);
        @unlink($xlsxPath);

        $this->assertSame([
            ['team_name', 'rank', 'kills', 'bonus_points', 'penalty_points', 'survival_time'],
            ['Apex Legends', '1', '6', '2', '0', '1620'],
            ['Alpha Warriors', '2', '9', '0', '1', '1510'],
        ], $sheets['Team Results']);

        $this->assertSame([
            ['team_name', 'player_name', 'game_uid', 'kills', 'assists', 'damage', 'headshots', 'revives', 'healing', 'survival_time', 'finishes'],
            ['Apex Legends', 'Apex_Sniper', '5223456701', '6', '1', '890', '3', '0', '50', '1620', '6'],
            ['Alpha Warriors', 'Alpha_IGL', '5123456701', '5', '2', '700', '2', '1', '100', '1510', '5'],
        ], $sheets['Player Results']);

        $response = $this->actingAs($organizer)
            ->get('/organizer/matches/55/results/export');

        $response->assertOk();
        $this->assertStringContainsString(
            'tournax-match-55-results-export.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_import_parses_two_sheets_submits_results_and_builds_report(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $match = $this->buildMatchGraph(matchId: 55, ownerId: 10);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);

        $capturedDto      = null;
        $matchResultSvc   = Mockery::mock(MatchResultService::class);
        $matchResultSvc->shouldReceive('submitResults')
            ->once()
            ->withArgs(function (SubmitMatchResultsDTO $dto) use (&$capturedDto): bool {
                $capturedDto = $dto;
                return true;
            });

        $notificationRepo = Mockery::mock(NotificationRepositoryInterface::class);
        $notificationRepo->shouldReceive('resolveUserIdsForMatch')->once()->with($match)->andReturn([]);

        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(MatchResultService::class, $matchResultSvc);
        $this->app->instance(PlayerNotificationService::class, new PlayerNotificationService($notificationRepo));

        $file = $this->makeTwoSheetUploadedFile(
            teamRows: [
                ['Alpha Warriors', '1', '9', '2', '0', '1650'],
                ['Apex Legends', '2', '', '0', '1', '1500'],
            ],
            playerRows: [
                ['Alpha Warriors', 'Alpha_IGL', '5123456701', '5', '2', '800', '2', '1', '120', '1650', '5'],
                ['Alpha Warriors', 'Alpha_Frag', '5123456702', '4', '1', '650', '1', '0', '80', '1650', '4'],
                ['Apex Legends', 'Apex_Sniper', '5223456701', '6', '0', '910', '3', '0', '40', '1500', '6'],
            ],
        );

        /** @var MatchResultsExcelService $service */
        $service = $this->app->make(MatchResultsExcelService::class);
        $result  = $service->import(new ImportMatchResultsDTO(
            matchId:     55,
            organizerId: 10,
            file:        $file,
        ));

        @unlink($file->getRealPath());

        $this->assertNotNull($capturedDto);
        $this->assertSame(55, $capturedDto->matchId);
        $this->assertCount(2, $capturedDto->results);
        $this->assertSame(9, $capturedDto->results[0]->kills);
        $this->assertSame(6, $capturedDto->results[1]->kills); // Auto-summed from Player Results sheet when blank
        $this->assertCount(2, $capturedDto->results[0]->players);
        $this->assertSame(1001, $capturedDto->results[0]->players[0]->playerId);

        $this->assertSame(2, $result['teams_recorded']);
        $this->assertSame(3, $result['players_recorded']);
        $this->assertSame(5, $result['rows_processed']);
        $this->assertSame(5, $result['report']['processed']);
        $this->assertSame(2, $result['report']['succeeded']);
        $this->assertSame(0, $result['report']['failed']);
        $this->assertCount(5, $result['report']['logs']);
    }

    public function test_import_rejects_kill_sum_mismatch_and_unknown_player_with_report(): void
    {
        $match = $this->buildMatchGraph(matchId: 55, ownerId: 10);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $file = $this->makeTwoSheetUploadedFile(
            teamRows: [
                ['Alpha Warriors', '1', '3', '0', '0', '1600'],
            ],
            playerRows: [
                ['Alpha Warriors', 'Alpha_IGL', '5123456701', '5', '0', '700', '0', '0', '0', '1600', '5'],
                ['Alpha Warriors', 'GhostPlayer', '', '1', '0', '100', '0', '0', '0', '500', '1'],
            ],
        );

        /** @var MatchResultsExcelService $service */
        $service = $this->app->make(MatchResultsExcelService::class);

        try {
            $service->import(new ImportMatchResultsDTO(
                matchId:     55,
                organizerId: 10,
                file:        $file,
            ));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $msg = implode("\n", $e->errors()['file'] ?? []);
            $this->assertStringContainsString("Player 'GhostPlayer' was not found", $msg);
            $this->assertStringContainsString('Total player kills (5)', $msg);
            $this->assertInstanceOf(SpreadsheetImportValidationException::class, $e);
            $this->assertSame(3, $e->report['processed']);
            $this->assertSame(0, $e->report['succeeded']);
            $this->assertSame(2, $e->report['failed']);
        } finally {
            @unlink($file->getRealPath());
        }
    }

    public function test_import_match_results_request_validates_supported_file_extensions(): void
    {
        $request = new ImportMatchResultsRequest();
        $rules   = $request->rules();
        $rules['match_id'] = ['required', 'integer'];

        $invalidFile = UploadedFile::fake()->create('results.pdf', 10, 'application/pdf');
        $validator   = Validator::make([
            'match_id' => 1,
            'file'     => $invalidFile,
        ], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('file', $validator->errors()->toArray());
    }
}
