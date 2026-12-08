<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\CreatePlayerDTO;
use App\DTOs\CreateTeamDTO;
use App\DTOs\ImportTeamsPlayersDTO;
use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Http\Requests\Tournament\ImportTeamsPlayersRequest;
use App\Models\Player;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Tournament\SpreadsheetWorkbookService;
use App\Services\Tournament\TeamExcelImportService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Mockery;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Reader\XLSX\Reader as XlsxReader;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class TeamExcelImportTest extends TestCase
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

    /**
     * @param list<list<string>> $rows
     */
    private function makeXlsxUploadedFile(array $rows, string $filename = 'squads.xlsx'): UploadedFile
    {
        $path   = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test-import-' . uniqid('', true) . '.xlsx';
        $writer = new XlsxWriter();
        $writer->openToFile($path);

        foreach ($rows as $row) {
            $writer->addRow(Row::fromValues($row));
        }

        $writer->close();

        return new UploadedFile(
            $path,
            $filename,
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    public function test_guests_are_redirected_from_import_routes(): void
    {
        $this->get('/organizer/tournaments/1/teams/import-template')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->get('/organizer/tournaments/1/teams/export')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->post('/organizer/teams/import', [])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_non_owner_organizer_is_forbidden_from_downloading_template(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $otherOrganizer = $this->fakeOrganizer(99);
        $tournament     = new Tournament(['name' => 'Secret Cup', 'created_by' => 10]);
        $tournament->id = 5;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->twice()->with(5)->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $this->actingAs($otherOrganizer)
            ->get('/organizer/tournaments/5/teams/import-template')
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get('/organizer/tournaments/5/teams/export')
            ->assertForbidden();
    }

    public function test_sample_xlsx_template_downloads_with_expected_columns_and_sample_rows(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $organizer      = $this->fakeOrganizer(10);
        $tournament     = new Tournament([
            'name'                 => 'Winter Cup',
            'created_by'           => 10,
            'max_players_per_team' => 4,
        ]);
        $tournament->id = 7;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(7)->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $service = $this->app->make(TeamExcelImportService::class);
        $path    = $service->generateSampleWorkbook($tournament);

        $this->assertFileExists($path);

        $reader = new XlsxReader();
        $reader->open($path);
        $extracted = [];
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $extracted[] = $row->toArray();
            }
            break;
        }
        $reader->close();
        @unlink($path);

        $this->assertSame(['team_name', 'short_name', 'country', 'player_name', 'game_uid', 'role'], $extracted[0]);
        $this->assertCount(9, $extracted); // 1 header + 2 sample squads x 4 players
        $this->assertSame('Alpha Warriors', $extracted[1][0]);

        $response = $this->actingAs($organizer)->get('/organizer/tournaments/7/teams/import-template');
        $response->assertOk();
        $this->assertStringContainsString(
            'tournax-squads-template-7.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_import_service_parses_xlsx_groups_players_and_persists_via_repositories(): void
    {
        $tournament = new Tournament([
            'max_teams'            => 16,
            'max_players_per_team' => 4,
            'created_by'           => 10,
        ]);
        $tournament->id = 12;

        $uploadedFile = $this->makeXlsxUploadedFile([
            ['Team Name', 'Short Name', 'Country', 'Player Name', 'Game UID', 'Role'],
            ['Soul Esports', 'SOUL', 'ind', 'SoulMortal', '5123456789', 'igl'],
            ['Soul Esports', 'SOUL', 'ind', 'SoulGoblin', '5123456790', 'fragger'],
            ['Existing Squad', 'EXST', 'IND', 'OldPlayer', '5999999999', 'support'],
            ['GoSolo Epigrotive Gaming', 'GSEG', 'IND', 'Jonathan', '5222222222', 'fragger'],
        ]);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(static fn (callable $callback) => $callback());

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('lockForRegistration')->once()->with(12)->andReturn($tournament);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('getRegisteredTeamNamesInTournament')->once()->with(12)->andReturn(['existing squad']);
        $teamRepo->shouldReceive('getRegisteredGameUidsInTournament')->once()->with(12)->andReturn([]);
        $teamRepo->shouldReceive('countTournamentTeams')->once()->with(12)->andReturn(1);

        $soulTeam       = new Team(['name' => 'Soul Esports']);
        $soulTeam->id   = 101;
        $godlTeam       = new Team(['name' => 'GoSolo Epigrotive Gaming']);
        $godlTeam->id   = 102;

        $teamRepo->shouldReceive('create')
            ->twice()
            ->withArgs(static fn (CreateTeamDTO $dto): bool => in_array($dto->name, ['Soul Esports', 'GoSolo Epigrotive Gaming'], true))
            ->andReturn($soulTeam, $godlTeam);

        $teamRepo->shouldReceive('registerToTournament')
            ->once()
            ->with(101, 12, TournamentTeamStatus::Approved);
        $teamRepo->shouldReceive('registerToTournament')
            ->once()
            ->with(102, 12, TournamentTeamStatus::Approved);

        $teamRepo->shouldReceive('addPlayer')
            ->times(3)
            ->withArgs(static fn (CreatePlayerDTO $dto): bool => in_array($dto->teamId, [101, 102], true))
            ->andReturn(new Player(['name' => 'MockPlayer']));

        $service = new TeamExcelImportService($tournamentRepo, $teamRepo, $this->app->make(SpreadsheetWorkbookService::class));

        try {
            $result = $service->import(new ImportTeamsPlayersDTO(
                tournamentId: 12,
                organizerId:  10,
                file:         $uploadedFile,
                skipExisting: true,
            ));

            $this->assertSame(2, $result['teams_created']);
            $this->assertSame(3, $result['players_created']);
            $this->assertSame(1, $result['teams_skipped']);
            $this->assertSame(4, $result['rows_processed']);
            $this->assertSame(4, $result['report']['processed']);
            $this->assertSame(2, $result['report']['succeeded']);
            $this->assertSame(1, $result['report']['skipped']);
            $this->assertSame(0, $result['report']['failed']);
            $this->assertCount(3, $result['report']['logs']);
            $this->assertSame('skipped', $result['report']['logs'][2]['status']);
        } finally {
            @unlink($uploadedFile->getRealPath());
        }
    }

    public function test_import_rejects_invalid_uid_invalid_role_and_duplicate_uid_with_row_numbers(): void
    {
        $tournament = new Tournament([
            'max_teams'            => 16,
            'max_players_per_team' => 2,
            'created_by'           => 10,
        ]);
        $tournament->id = 15;

        $uploadedFile = $this->makeXlsxUploadedFile([
            ['team_name', 'short_name', 'country', 'player_name', 'game_uid', 'role'],
            ['Squad One', 'S1', 'IND', 'PlayerA', '12345', 'igl'],
            ['Squad One', 'S1', 'IND', 'PlayerB', '12345', 'invalid_role'],
            ['Squad One', 'S1', 'IND', 'PlayerC', 'abc', 'fragger'],
            [str_repeat('A', 41), 'LONG', 'IND', 'PlayerD', '98765', 'fragger'],
        ]);

        DB::shouldReceive('transaction')
            ->once()
            ->andReturnUsing(static fn (callable $callback) => $callback());

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('lockForRegistration')->once()->with(15)->andReturn($tournament);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('getRegisteredTeamNamesInTournament')->once()->with(15)->andReturn([]);
        $teamRepo->shouldReceive('getRegisteredGameUidsInTournament')->once()->with(15)->andReturn([]);
        $teamRepo->shouldReceive('countTournamentTeams')->once()->with(15)->andReturn(0);
        $teamRepo->shouldNotReceive('create');

        $service = new TeamExcelImportService($tournamentRepo, $teamRepo, $this->app->make(SpreadsheetWorkbookService::class));

        try {
            $service->import(new ImportTeamsPlayersDTO(
                tournamentId: 15,
                organizerId:  10,
                file:         $uploadedFile,
                skipExisting: true,
            ));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $message = $e->errors()['file'][0] ?? '';
            $this->assertStringContainsString('Duplicate Game UID', $message);
            $this->assertStringContainsString('Invalid role', $message);
            $this->assertStringContainsString('must contain 2 to 18 digits', $message);
            $this->assertStringContainsString('exceeds maximum 2 players per team', $message);
            $this->assertStringContainsString('exceeds 40 characters', $message);
            $this->assertInstanceOf(SpreadsheetImportValidationException::class, $e);
            $this->assertSame(4, $e->report['processed']);
            $this->assertSame(0, $e->report['succeeded']);
            $this->assertSame(3, $e->report['failed']);
            $this->assertNotEmpty($e->report['logs']);
        } finally {
            @unlink($uploadedFile->getRealPath());
        }
    }

    public function test_import_request_validates_supported_file_extensions(): void
    {
        $request = new ImportTeamsPlayersRequest();
        $rules   = $request->rules();
        $rules['tournament_id'] = ['required', 'integer'];

        $invalidFile = UploadedFile::fake()->create('bad.pdf', 10, 'application/pdf');
        $validator   = Validator::make([
            'tournament_id' => 1,
            'file'          => $invalidFile,
        ], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('file', $validator->errors()->toArray());
    }

    public function test_organizer_can_export_teams_and_players_in_import_compatible_xlsx_format(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $organizer      = $this->fakeOrganizer(10);
        $tournament     = new Tournament(['name' => 'Autumn Invitational', 'created_by' => 10]);
        $tournament->id = 8;

        $teamAlpha = new Team(['name' => 'Team Alpha', 'short_name' => 'ALP', 'country' => 'IN']);
        $teamAlpha->id = 101;
        $playerOne = new Player([
            'name'     => 'AlphaIGL',
            'game_uid' => '555000111',
            'role'     => PlayerRole::IGL->value,
        ]);
        $playerTwo = new Player([
            'name'     => 'AlphaFragger',
            'game_uid' => '555000222',
            'role'     => PlayerRole::Fragger->value,
        ]);
        $teamAlpha->setRelation('players', new EloquentCollection([$playerOne, $playerTwo]));

        $teamEmpty = new Team(['name' => 'Solo Roster', 'short_name' => 'SLR', 'country' => 'NP']);
        $teamEmpty->id = 102;
        $teamEmpty->setRelation('players', new EloquentCollection());

        $exportedCollection = new EloquentCollection([$teamAlpha, $teamEmpty]);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(8)->andReturn($tournament);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('getByTournament')->twice()->with(8)->andReturn($exportedCollection);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        /** @var TeamExcelImportService $service */
        $service  = $this->app->make(TeamExcelImportService::class);
        $xlsxPath = $service->exportTournamentWorkbook($tournament);

        $this->assertFileExists($xlsxPath);

        $rows   = [];
        $reader = new XlsxReader();
        $reader->open($xlsxPath);
        foreach ($reader->getSheetIterator() as $sheet) {
            foreach ($sheet->getRowIterator() as $row) {
                $rows[] = $row->toArray();
            }
            break;
        }
        $reader->close();
        @unlink($xlsxPath);

        $this->assertSame([
            ['team_name', 'short_name', 'country', 'player_name', 'game_uid', 'role'],
            ['Team Alpha', 'ALP', 'IN', 'AlphaIGL', '555000111', 'igl'],
            ['Team Alpha', 'ALP', 'IN', 'AlphaFragger', '555000222', 'fragger'],
            ['Solo Roster', 'SLR', 'NP', '', '', ''],
        ], $rows);

        $response = $this->actingAs($organizer)
            ->get('/organizer/tournaments/8/teams/export');

        $response->assertOk();
        $this->assertStringContainsString(
            'tournax-squads-export-8.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
    }
}

