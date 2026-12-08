<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Actions\Tournament\ResetGroupSeedingAction;
use App\DTOs\ImportRoundSeedingDTO;
use App\DTOs\ResetGroupSeedingDTO;
use App\Enums\RoleEnum;
use App\Exceptions\GroupException;
use App\Exceptions\SpreadsheetImportValidationException;
use App\Http\Requests\Tournament\ImportRoundSeedingRequest;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\SubscriptionFeature;
use App\Models\SubscriptionPlan;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Models\UserSubscription;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Repositories\Contracts\RoundRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Services\PlanQuotaService;
use App\Services\Tournament\RoundSeedingExcelService;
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

class RoundSeedingExcelTest extends TestCase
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
    private function makeXlsxUploadedFile(array $rows, string $filename = 'seeding.xlsx'): UploadedFile
    {
        $path   = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'test-seeding-' . uniqid('', true) . '.xlsx';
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

    private function buildRoundGraph(int $roundId = 12, int $ownerId = 10, array $groupsData = []): Round
    {
        $tournament     = new Tournament(['name' => 'Spring Major', 'created_by' => $ownerId]);
        $tournament->id = 44;

        $stage     = new Stage(['name' => 'Qualifiers', 'tournament_id' => 44]);
        $stage->id = 3;
        $stage->setRelation('tournament', $tournament);

        $round     = new Round(['name' => 'Round 1', 'stage_id' => 3]);
        $round->id = $roundId;
        $round->setRelation('stage', $stage);

        $groups = new EloquentCollection();
        foreach ($groupsData as $groupItem) {
            $group     = new Group(['name' => $groupItem['name'], 'display_order' => $groupItem['order']]);
            $group->id = $groupItem['id'];
            $group->setRelation('teams', new EloquentCollection($groupItem['teams'] ?? []));
            $groups->push($group);
        }

        $round->setRelation('groups', $groups);

        return $round;
    }

    private function bindProPlanQuota(int $organizerId): void
    {
        $proPlan     = new SubscriptionPlan(['slug' => 'pro-organizer', 'name' => 'Pro', 'price' => 499, 'is_active' => true, 'max_teams' => 512, 'max_tournaments' => 10]);
        $bulkFeature = new SubscriptionFeature(['name' => 'Bulk Squad Seeding']);
        $bulkFeature->setRelation('pivot', (object) ['value' => 'Yes']);
        $proPlan->setRelation('features', new EloquentCollection([$bulkFeature]));

        $sub = new UserSubscription(['user_id' => $organizerId, 'status' => 'active']);
        $sub->setRelation('plan', $proPlan);

        $quotaRepo = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $quotaRepo->shouldReceive('findActiveUserSubscription')->once()->with($organizerId)->andReturn($sub);
        $quotaRepo->shouldReceive('countActiveTournamentsForOrganizer')->once()->with($organizerId, ['draft', 'published', 'live'])->andReturn(0);

        $this->app->instance(PlanQuotaService::class, new PlanQuotaService($quotaRepo));
    }

    public function test_guests_are_redirected_from_seeding_excel_routes(): void
    {
        $this->get('/organizer/rounds/1/seeding/import-template')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->get('/organizer/rounds/1/seeding/export')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->post('/organizer/rounds/seeding/import', [])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_non_owner_organizer_is_forbidden_from_seeding_template_and_export(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $otherOrganizer = $this->fakeOrganizer(99);
        $round          = $this->buildRoundGraph(roundId: 12, ownerId: 10);

        $roundRepo = Mockery::mock(RoundRepositoryInterface::class);
        $roundRepo->shouldReceive('findWithSeedingRelations')->twice()->with(12)->andReturn($round);
        $this->app->instance(RoundRepositoryInterface::class, $roundRepo);

        $this->actingAs($otherOrganizer)
            ->get('/organizer/rounds/12/seeding/import-template')
            ->assertForbidden();

        $this->actingAs($otherOrganizer)
            ->get('/organizer/rounds/12/seeding/export')
            ->assertForbidden();
    }

    public function test_sample_template_uses_round_groups_and_tournament_squads(): void
    {
        $teamA = new Team(['name' => 'Alpha Warriors', 'short_name' => 'ALPH']);
        $teamA->id = 1;
        $teamB = new Team(['name' => 'Beta Strikers', 'short_name' => 'BETA']);
        $teamB->id = 2;

        $round = $this->buildRoundGraph(roundId: 12, ownerId: 10, groupsData: [
            ['id' => 101, 'name' => 'Group A', 'order' => 1],
            ['id' => 102, 'name' => 'Group B', 'order' => 2],
        ]);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('getByTournament')->once()->with(44)->andReturn(new EloquentCollection([$teamA, $teamB]));
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        /** @var RoundSeedingExcelService $service */
        $service  = $this->app->make(RoundSeedingExcelService::class);
        $xlsxPath = $service->generateSampleWorkbook($round);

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
            ['group_name', 'team_name', 'short_name', 'seed'],
            ['Group A', 'Alpha Warriors', 'ALPH', '1'],
            ['Group B', 'Beta Strikers', 'BETA', '1'],
        ], $rows);
    }

    public function test_organizer_can_export_round_seeding_in_import_compatible_format(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $organizer = $this->fakeOrganizer(10);

        $teamOne = new Team(['name' => 'Team Alpha', 'short_name' => 'ALP']);
        $teamOne->id = 101;
        $teamOne->setRelation('pivot', (object) ['seed' => 2]);

        $teamTwo = new Team(['name' => 'Team Bravo', 'short_name' => 'BRV']);
        $teamTwo->id = 102;
        $teamTwo->setRelation('pivot', (object) ['seed' => 1]);

        $round = $this->buildRoundGraph(roundId: 12, ownerId: 10, groupsData: [
            ['id' => 202, 'name' => 'Group B', 'order' => 2, 'teams' => []],
            ['id' => 201, 'name' => 'Group A', 'order' => 1, 'teams' => [$teamOne, $teamTwo]],
        ]);

        $roundRepo = Mockery::mock(RoundRepositoryInterface::class);
        $roundRepo->shouldReceive('findWithSeedingRelations')->once()->with(12)->andReturn($round);
        $this->app->instance(RoundRepositoryInterface::class, $roundRepo);

        /** @var RoundSeedingExcelService $service */
        $service  = $this->app->make(RoundSeedingExcelService::class);
        $xlsxPath = $service->exportRoundSeedingWorkbook($round);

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
            ['group_name', 'team_name', 'short_name', 'seed'],
            ['Group A', 'Team Bravo', 'BRV', '1'],
            ['Group A', 'Team Alpha', 'ALP', '2'],
        ], $rows);

        $response = $this->actingAs($organizer)
            ->get('/organizer/rounds/12/seeding/export');

        $response->assertOk();
        $this->assertStringContainsString(
            'tournax-seeding-export-round-12.xlsx',
            (string) $response->headers->get('content-disposition'),
        );
    }

    public function test_seeding_import_assigns_moves_and_updates_seeds_via_repositories(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $teamOne = new Team(['name' => 'Existing Squad', 'short_name' => 'EXS']);
        $teamOne->id = 101;
        $teamOne->setRelation('pivot', (object) ['seed' => 1]);

        $teamTwo = new Team(['name' => 'Newcomer Squad', 'short_name' => 'NEW']);
        $teamTwo->id = 102;

        $round = $this->buildRoundGraph(roundId: 12, ownerId: 10, groupsData: [
            ['id' => 201, 'name' => 'Group A', 'order' => 1, 'teams' => [$teamOne]],
            ['id' => 202, 'name' => 'Group B', 'order' => 2, 'teams' => []],
        ]);
        $groupA = $round->groups[0];
        $groupB = $round->groups[1];

        $roundRepo = Mockery::mock(RoundRepositoryInterface::class);
        $roundRepo->shouldReceive('findWithSeedingRelations')->once()->with(12)->andReturn($round);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('getByTournament')->once()->with(44)->andReturn(new EloquentCollection([$teamOne, $teamTwo]));

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('hasMatchResultsForTeam')->once()->with(201, 101)->andReturn(false);
        $groupRepo->shouldReceive('removeTeam')->once()->with($groupA, 101);
        $groupRepo->shouldReceive('addTeam')->once()->with($groupB, 101, 3);
        $groupRepo->shouldReceive('addTeam')->once()->with($groupA, 102, 1);

        $this->app->instance(RoundRepositoryInterface::class, $roundRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);
        $this->app->instance(GroupRepositoryInterface::class, $groupRepo);
        $this->bindProPlanQuota(10);

        $file = $this->makeXlsxUploadedFile([
            ['group_name', 'team_name', 'short_name', 'seed'],
            ['Group B', 'Existing Squad', 'EXS', '3'],
            ['Group A', 'Newcomer Squad', 'NEW', ''],
        ]);

        /** @var RoundSeedingExcelService $service */
        $service = $this->app->make(RoundSeedingExcelService::class);
        $result  = $service->import(new ImportRoundSeedingDTO(
            roundId:         12,
            organizerId:     10,
            file:            $file,
            replaceExisting: true,
        ));

        @unlink($file->getRealPath());

        $this->assertSame(1, $result['assigned']);
        $this->assertSame(1, $result['updated']);
        $this->assertSame(0, $result['skipped']);
        $this->assertSame(2, $result['rows_processed']);
        $this->assertSame(44, $result['tournament_id']);
        $this->assertSame('Round 1', $result['round_name']);
        $this->assertSame(2, $result['report']['processed']);
        $this->assertSame(2, $result['report']['succeeded']);
        $this->assertSame(0, $result['report']['skipped']);
        $this->assertSame(0, $result['report']['failed']);
        $this->assertCount(2, $result['report']['logs']);
    }

    public function test_seeding_import_rejects_unknown_group_unknown_team_and_duplicates_with_row_numbers(): void
    {
        DB::shouldReceive('transaction')->once()->andReturnUsing(fn (callable $cb) => $cb());

        $teamOne = new Team(['name' => 'Alpha Warriors', 'short_name' => 'ALPH']);
        $teamOne->id = 101;

        $round = $this->buildRoundGraph(roundId: 12, ownerId: 10, groupsData: [
            ['id' => 201, 'name' => 'Group A', 'order' => 1, 'teams' => []],
        ]);

        $roundRepo = Mockery::mock(RoundRepositoryInterface::class);
        $roundRepo->shouldReceive('findWithSeedingRelations')->once()->with(12)->andReturn($round);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('getByTournament')->once()->with(44)->andReturn(new EloquentCollection([$teamOne]));

        $this->app->instance(RoundRepositoryInterface::class, $roundRepo);
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);
        $this->bindProPlanQuota(10);

        $file = $this->makeXlsxUploadedFile([
            ['group_name', 'team_name', 'short_name', 'seed'],
            ['Group A', 'Alpha Warriors', 'ALPH', '1'],
            ['Group Z', 'Alpha Warriors', 'ALPH', '0'],
            ['Group A', 'Unknown Squad', 'UNK', '2'],
        ]);

        /** @var RoundSeedingExcelService $service */
        $service = $this->app->make(RoundSeedingExcelService::class);

        try {
            $service->import(new ImportRoundSeedingDTO(
                roundId:     12,
                organizerId: 10,
                file:        $file,
            ));
            $this->fail('Expected ValidationException was not thrown.');
        } catch (ValidationException $e) {
            $msg = implode("\n", $e->errors()['file'] ?? []);
            $this->assertStringContainsString("Row 3: Lobby group 'Group Z' does not exist", $msg);
            $this->assertStringContainsString("Row 3: Duplicate squad 'Alpha Warriors'", $msg);
            $this->assertStringContainsString("Row 3: seed '0' must be a positive whole number", $msg);
            $this->assertStringContainsString("Row 4: Squad 'Unknown Squad' is not registered in this tournament.", $msg);
            $this->assertInstanceOf(SpreadsheetImportValidationException::class, $e);
            $this->assertSame(3, $e->report['processed']);
            $this->assertSame(0, $e->report['succeeded']);
            $this->assertSame(2, $e->report['failed']);
            $this->assertCount(4, $e->report['logs']);
        } finally {
            @unlink($file->getRealPath());
        }
    }

    public function test_import_seeding_request_validates_supported_file_extensions(): void
    {
        $request = new ImportRoundSeedingRequest();
        $rules   = $request->rules();
        $rules['round_id'] = ['required', 'integer'];

        $invalidFile = UploadedFile::fake()->create('seeding.pdf', 10, 'application/pdf');
        $validator   = Validator::make([
            'round_id' => 1,
            'file'     => $invalidFile,
        ], $rules);

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('file', $validator->errors()->toArray());
    }

    public function test_guests_are_redirected_from_reset_group_seeding_route(): void
    {
        $this->post('/organizer/groups/reset-seeding', ['group_id' => 1])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_reset_group_seeding_action_clears_unscored_group_teams(): void
    {
        $teamOne = new Team(['name' => 'Alpha Warriors', 'short_name' => 'ALPH']);
        $teamOne->id = 101;

        $round = $this->buildRoundGraph(roundId: 12, ownerId: 10, groupsData: [
            ['id' => 201, 'name' => 'Group A', 'order' => 1, 'teams' => [$teamOne]],
        ]);
        $groupA = $round->groups[0];
        $groupA->setRelation('round', $round);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('findById')->once()->with(201)->andReturn($groupA);
        $groupRepo->shouldReceive('hasMatchResults')->once()->with(201)->andReturn(false);
        $groupRepo->shouldReceive('clearTeams')->once()->with($groupA)->andReturn(1);

        $action = new ResetGroupSeedingAction($groupRepo);
        $result = $action->handle(new ResetGroupSeedingDTO(groupId: 201));

        $this->assertSame([
            'removed'       => 1,
            'tournament_id' => 44,
            'group_name'    => 'Group A',
        ], $result);
    }

    public function test_reset_group_seeding_action_blocks_reset_when_match_results_exist(): void
    {
        $teamOne = new Team(['name' => 'Alpha Warriors', 'short_name' => 'ALPH']);
        $teamOne->id = 101;

        $round = $this->buildRoundGraph(roundId: 12, ownerId: 10, groupsData: [
            ['id' => 201, 'name' => 'Group A', 'order' => 1, 'teams' => [$teamOne]],
        ]);
        $groupA = $round->groups[0];
        $groupA->setRelation('round', $round);

        $groupRepo = Mockery::mock(GroupRepositoryInterface::class);
        $groupRepo->shouldReceive('findById')->once()->with(201)->andReturn($groupA);
        $groupRepo->shouldReceive('hasMatchResults')->once()->with(201)->andReturn(true);
        $groupRepo->shouldNotReceive('clearTeams');

        $action = new ResetGroupSeedingAction($groupRepo);

        $this->expectException(GroupException::class);
        $this->expectExceptionMessage("Cannot reset seeding for 'Group A'");
        $action->handle(new ResetGroupSeedingDTO(groupId: 201));
    }
}
