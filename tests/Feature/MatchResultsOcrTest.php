<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\ParseMatchResultsOcrDTO;
use App\DTOs\UpdateProfileDTO;
use App\Enums\OcrDriver;
use App\Enums\RoleEnum;
use App\Exceptions\MatchException;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Requests\Tournament\ParseMatchResultsOcrRequest;
use App\Http\Resources\ProfileResource;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\OcrUsageLog;
use App\Models\Player;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use App\Repositories\Contracts\ProfileRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use App\Services\Ocr\GeminiScoreboardOcrDriver;
use App\Services\Ocr\OcrDriverManager;
use App\Services\Ocr\RosterIgnMatcher;
use App\Services\Ocr\TesseractScoreboardOcrDriver;
use App\Services\Tournament\MatchResultsOcrService;
use Gemini\Contracts\ClientContract;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use Gemini\Testing\ClientFake;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class MatchResultsOcrTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static fn (string $k, ?string $default = null): ?string => $default);
        $this->app->instance(AppSettingRepositoryInterface::class, $settingRepo);

        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usageRepo->shouldReceive('countSuccessfulRequestsSince')->andReturn(0);
        $usageRepo->shouldReceive('sumTokensSince')->andReturn(0);
        $usageRepo->shouldReceive('create')->andReturn(new OcrUsageLog());
        $this->app->instance(OcrUsageRepositoryInterface::class, $usageRepo);

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('findById')->andReturn(null)->byDefault();
        $this->app->instance(UserRepositoryInterface::class, $userRepo);
    }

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
        $tournament     = new Tournament(['name' => 'BGMI Pro Series', 'created_by' => $ownerId]);
        $tournament->id = 44;

        $stage     = new Stage(['name' => 'League', 'tournament_id' => 44]);
        $stage->id = 3;
        $stage->setRelation('tournament', $tournament);

        $round     = new Round(['name' => 'Week 1', 'stage_id' => 3]);
        $round->id = 12;
        $round->setRelation('stage', $stage);

        $team1     = new Team(['name' => 'Team Soul', 'short_name' => 'SOUL']);
        $team1->id = 101;
        $team1->setRelation('pivot', (object) ['slot' => 1]);
        $team1->setRelation('players', new EloquentCollection([
            $this->makePlayer(1001, 'RaZaÖP'),
            $this->makePlayer(1002, 'iSPYShyJOD'),
            $this->makePlayer(1003, 'STREETツGARUDA'),
            $this->makePlayer(1004, 'RiYa'),
        ]));

        $team2     = new Team(['name' => 'iQOO Soul', 'short_name' => 'IQOO']);
        $team2->id = 102;
        $team2->setRelation('pivot', (object) ['slot' => 2]);
        $team2->setRelation('players', new EloquentCollection([
            $this->makePlayer(2001, 'iQOOConxChiru9'),
            $this->makePlayer(2002, 'babitaaaJiiiii'),
            $this->makePlayer(2003, 'iQOOConxKISHAN'),
            $this->makePlayer(2004, 'MadarAJôD13'),
        ]));

        $team3     = new Team(['name' => 'Team X', 'short_name' => 'TMX']);
        $team3->id = 103;
        $team3->setRelation('pivot', (object) ['slot' => 3]);
        $team3->setRelation('players', new EloquentCollection([
            $this->makePlayer(3001, 'iE · KAEL'),
            $this->makePlayer(3002, 'ØP๛HARSHIT01'),
            $this->makePlayer(3003, 'iQOOConxSunny'),
        ]));

        $group     = new Group(['name' => 'Group A', 'round_id' => 12]);
        $group->id = 201;
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$team1, $team2, $team3]));

        $match             = new GameMatch(['match_number' => 1, 'name' => 'Match 1', 'group_id' => 201]);
        $match->id         = $matchId;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$team1, $team2, $team3]));

        return $match;
    }

    private function makePlayer(int $id, string $name): Player
    {
        $player     = new Player(['name' => $name, 'game_uid' => (string) (5000000000 + $id)]);
        $player->id = $id;

        return $player;
    }

    private function makeFakePngUpload(string $name = 'scoreboard.png'): UploadedFile
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'tournax-ocr-test-') . '.png';
        $img     = imagecreatetruecolor(240, 120);
        $bg      = imagecolorallocate($img, 20, 20, 20);
        $fg      = imagecolorallocate($img, 240, 240, 240);
        imagefill($img, 0, 0, $bg);
        imagestring($img, 5, 16, 40, 'RaZaOP 4 finishes', $fg);
        imagepng($img, $tmpPath);
        imagedestroy($img);

        return new UploadedFile($tmpPath, $name, 'image/png', null, true);
    }

    public function test_guests_are_redirected_from_ocr_parse_route(): void
    {
        $this->post('/organizer/matches/results/ocr-parse', [])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));
    }

    public function test_non_owner_organizer_is_forbidden_from_ocr_parse_route(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);

        $otherOrganizer = $this->fakeOrganizer(99);
        $match          = $this->buildMatchGraph(matchId: 55, ownerId: 10);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $this->actingAs($otherOrganizer)
            ->postJson('/organizer/matches/results/ocr-parse', [
                'match_id' => 55,
            ])
            ->assertForbidden();
    }

    public function test_request_rules_reject_invalid_mime_and_out_of_range_starting_rank(): void
    {
        $request = new ParseMatchResultsOcrRequest();
        $rules   = $request->rules();
        unset($rules['match_id']); // Skip DB exists check without pdo_sqlite

        $badFile   = UploadedFile::fake()->create('notes.pdf', 100, 'application/pdf');
        $validator = Validator::make([
            'images'        => [$badFile],
            'starting_rank' => 0,
        ], $rules, $request->messages(), $request->attributes());

        $this->assertTrue($validator->fails());
        $this->assertArrayHasKey('images.0', $validator->errors()->toArray());
        $this->assertArrayHasKey('starting_rank', $validator->errors()->toArray());
    }

    public function test_ocr_service_fuzzy_matches_unicode_and_noisy_igns_and_groups_squad_ranks(): void
    {
        $match = $this->buildMatchGraph(matchId: 55, ownerId: 10);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);

        $upload = $this->makeFakePngUpload();

        $driver = Mockery::mock(MatchScoreboardOcrDriverInterface::class);
        $driver->shouldReceive('extractFromImages')
            ->once()
            ->andReturn([
                [
                    'image_index' => 0,
                    'lines'       => [
                        ['column' => 'left', 'raw_text' => 'RaZaOP 4 finishes', 'ign_guess' => 'RaZaOP', 'finishes' => 4, 'detected_rank' => null],
                        ['column' => 'left', 'raw_text' => 'iSPYShyJOD 3 finishes', 'ign_guess' => 'iSPYShyJOD', 'finishes' => 3, 'detected_rank' => null],
                        ['column' => 'left', 'raw_text' => 'STREETS GARUDA 1 finish', 'ign_guess' => 'STREET GARUDA', 'finishes' => 1, 'detected_rank' => null],
                        ['column' => 'left', 'raw_text' => '1—RiYa 1 finish', 'ign_guess' => 'RiYa', 'finishes' => 1, 'detected_rank' => null],
                        ['column' => 'left', 'raw_text' => 'iQOOConxChiru9 0 finishes', 'ign_guess' => 'iQOOConxChiru9', 'finishes' => 0, 'detected_rank' => null],
                        ['column' => 'left', 'raw_text' => '2 babitaaaJiiiii 6 finishes', 'ign_guess' => 'babitaaaJiiiii', 'finishes' => 6, 'detected_rank' => 2],
                        ['column' => 'left', 'raw_text' => 'iQO0ConxKISHAN 0 finishes', 'ign_guess' => 'iQO0ConxKISHAN', 'finishes' => 0, 'detected_rank' => null],
                        ['column' => 'left', 'raw_text' => 'MadarAJoD13 1 finish', 'ign_guess' => 'MadarAJoD13', 'finishes' => 1, 'detected_rank' => null],
                        ['column' => 'right', 'raw_text' => 'iE - KAEL 3 finishes', 'ign_guess' => 'iE KAEL', 'finishes' => 3, 'detected_rank' => null],
                        ['column' => 'right', 'raw_text' => '0 finishes', 'ign_guess' => '', 'finishes' => 0, 'detected_rank' => 3],
                        ['column' => 'right', 'raw_text' => 'DP~HARSHITOI 1 finish', 'ign_guess' => 'HARSHITOI', 'finishes' => 1, 'detected_rank' => null],
                        ['column' => 'right', 'raw_text' => 'iQOOConxSunny 3 finishes', 'ign_guess' => 'iQOOConxSunny', 'finishes' => 3, 'detected_rank' => null],
                        ['column' => 'right', 'raw_text' => 'UnknownSub 2 finishes', 'ign_guess' => 'UnknownSub', 'finishes' => 2, 'detected_rank' => null],
                    ],
                ],
            ]);

        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(MatchScoreboardOcrDriverInterface::class, $driver);

        /** @var MatchResultsOcrService $service */
        $service = $this->app->make(MatchResultsOcrService::class);
        $dto     = new ParseMatchResultsOcrDTO(matchId: 55, organizerId: 10, images: [$upload], startingRank: 1);

        $result = $service->parse($dto);
        @unlink($upload->getPathname());

        $this->assertCount(3, $result['matched_teams']);

        $this->assertSame(101, $result['matched_teams'][0]['team_id']);
        $this->assertSame(1, $result['matched_teams'][0]['rank']);
        $this->assertSame(9, $result['matched_teams'][0]['kills']);
        $this->assertCount(4, $result['matched_teams'][0]['players']);

        $this->assertSame(102, $result['matched_teams'][1]['team_id']);
        $this->assertSame(2, $result['matched_teams'][1]['rank']);
        $this->assertSame(7, $result['matched_teams'][1]['kills']);

        $this->assertSame(103, $result['matched_teams'][2]['team_id']);
        $this->assertSame(3, $result['matched_teams'][2]['rank']);
        $this->assertSame(7, $result['matched_teams'][2]['kills']);

        $this->assertCount(2, $result['unmatched_lines']);
        $this->assertSame(11, $result['stats']['players_matched']);
    }

    public function test_ocr_service_rejects_unauthorized_organizer(): void
    {
        $match     = $this->buildMatchGraph(matchId: 55, ownerId: 10);
        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);

        $driver = Mockery::mock(MatchScoreboardOcrDriverInterface::class);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(MatchScoreboardOcrDriverInterface::class, $driver);

        /** @var MatchResultsOcrService $service */
        $service = $this->app->make(MatchResultsOcrService::class);
        $upload  = $this->makeFakePngUpload();

        $this->expectException(MatchException::class);
        $this->expectExceptionMessage('Unauthorized access to this match.');

        try {
            $service->parse(new ParseMatchResultsOcrDTO(55, 99, [$upload]));
        } finally {
            @unlink($upload->getPathname());
        }
    }

    public function test_tesseract_driver_runs_on_scoreboard_image_without_errors(): void
    {
        /** @var TesseractScoreboardOcrDriver $driver */
        $driver = $this->app->make(TesseractScoreboardOcrDriver::class);
        $upload = $this->makeFakePngUpload('synthetic-board.png');

        $extracted = $driver->extractFromImages([$upload->getPathname()]);
        @unlink($upload->getPathname());

        $this->assertCount(1, $extracted);
        $this->assertArrayHasKey('lines', $extracted[0]);
        $this->assertNotEmpty($extracted[0]['lines']);
    }

    public function test_tesseract_driver_extracts_pubg_summary_table_layout(): void
    {
        $tmpPath = tempnam(sys_get_temp_dir(), 'tournax-summary-') . '.png';
        $img     = imagecreatetruecolor(1024, 768);
        $bg      = imagecolorallocate($img, 24, 30, 38);
        $white   = imagecolorallocate($img, 245, 245, 245);
        $gold    = imagecolorallocate($img, 235, 190, 50);
        $dark    = imagecolorallocate($img, 18, 20, 22);
        imagefill($img, 0, 0, $bg);

        // Top rank shield "#3 /52"
        imagefilledrectangle($img, 410, 4, 610, 72, $gold);
        $ttfPath = '/usr/share/fonts/truetype/gentium-basic/GenBasBI.ttf';
        if (is_file($ttfPath) && function_exists('imagettftext')) {
            imagettftext($img, 28, 0, 455, 50, $dark, $ttfPath, '#3 /52');
        } else {
            imagestring($img, 5, 480, 22, '#3 /52', $dark);
        }

        // Summary table header row
        imagestring($img, 5, 225, 255, 'Player', $white);
        imagestring($img, 5, 485, 255, 'Eliminations', $white);
        imagestring($img, 5, 610, 255, 'Assists', $white);
        imagestring($img, 5, 700, 255, 'Damage', $white);

        // Squad rows
        $rows = [
            ['MES_SHAH', '9', 300],
            ['REX_IGL', '11', 352],
            ['MURTAZA', '8', 404],
            ['uFKRock', '2', 456],
        ];
        foreach ($rows as [$name, $kills, $y]) {
            imagestring($img, 5, 242, $y, $name, $white);
            imagestring($img, 5, 515, $y, $kills, $white);
        }

        imagepng($img, $tmpPath);
        imagedestroy($img);

        /** @var TesseractScoreboardOcrDriver $driver */
        $driver    = $this->app->make(TesseractScoreboardOcrDriver::class);
        $extracted = $driver->extractFromImages([$tmpPath]);
        @unlink($tmpPath);

        $this->assertCount(1, $extracted);
        $lines = $extracted[0]['lines'];
        $this->assertNotEmpty($lines);
        $this->assertSame('summary', $lines[0]['column']);
        $this->assertSame(3, $lines[0]['detected_rank']);
    }

    public function test_roster_matcher_strips_border_noise_applies_clan_boost_and_flags_close_matches(): void
    {
        $tournament = new Tournament(['name' => 'Clans Cup', 'created_by' => 10]);
        $tournament->id = 44;
        $stage = new Stage(['name' => 'Finals', 'tournament_id' => 44]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['name' => 'Round 1']);
        $round->setRelation('stage', $stage);

        $teamA = new Team(['name' => 'Soul India', 'short_name' => 'SOUL']);
        $teamA->id = 10;
        $teamA->setRelation('pivot', (object) ['slot' => 1]);
        $teamA->setRelation('players', new EloquentCollection([
            $this->makePlayer(1, 'SOUL_Karan'),
            $this->makePlayer(2, 'ShadowX'),
        ]));

        $teamB = new Team(['name' => 'Alpha Clan', 'short_name' => 'ALPH']);
        $teamB->id = 11;
        $teamB->setRelation('pivot', (object) ['slot' => 2]);
        $teamB->setRelation('players', new EloquentCollection([
            $this->makePlayer(3, 'ALPH_Karan'),
            $this->makePlayer(4, 'ShadowZ'),
        ]));

        $group = new Group(['name' => 'Lobby']);
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$teamA, $teamB]));

        $match = new GameMatch(['match_number' => 1]);
        $match->id = 77;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$teamA, $teamB]));

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(77)->andReturn($match);

        $driver = Mockery::mock(MatchScoreboardOcrDriverInterface::class);
        $driver->shouldReceive('extractFromImages')->once()->andReturn([
            [
                'image_index' => 0,
                'lines'       => [
                    ['column' => 'summary', 'raw_text' => '” 7SOUL_Katan ‘ 5 eliminations', 'ign_guess' => '” 7SOUL_Katan ‘', 'finishes' => 5, 'detected_rank' => 2],
                    ['column' => 'summary', 'raw_text' => 'Shad0wQ 2 eliminations', 'ign_guess' => 'Shad0wQ', 'finishes' => 2, 'detected_rank' => null],
                ],
            ],
        ]);

        $upload = $this->makeFakePngUpload('noisy-clan.png');
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(MatchScoreboardOcrDriverInterface::class, $driver);

        /** @var MatchResultsOcrService $service */
        $service = $this->app->make(MatchResultsOcrService::class);
        $result  = $service->parse(new ParseMatchResultsOcrDTO(77, 10, [$upload], 1));
        @unlink($upload->getPathname());

        $this->assertSame(10, $result['matched_teams'][0]['team_id']);
        $this->assertSame(1, $result['matched_teams'][0]['players'][0]['player_id']);
        $this->assertNotEmpty($result['warnings']);
    }

    public function test_roster_matcher_handles_in_game_symbols_when_db_name_has_no_symbols(): void
    {
        $tournament = new Tournament(['name' => 'Symbol Test', 'created_by' => 10]);
        $tournament->id = 44;
        $stage = new Stage(['name' => 'Stage 1', 'tournament_id' => 44]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['name' => 'Round 1']);
        $round->setRelation('stage', $stage);

        $team = new Team(['name' => 'MES Esports', 'short_name' => 'MES']);
        $team->id = 33;
        $team->setRelation('pivot', (object) ['slot' => 1]);
        $team->setRelation('players', new EloquentCollection([
            $this->makePlayer(1, 'REXIGL'),
            $this->makePlayer(2, 'uFKRock'),
        ]));

        $group = new Group(['name' => 'Lobby']);
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$team]));
        $match = new GameMatch(['match_number' => 1]);
        $match->id = 78;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$team]));

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(78)->andReturn($match);

        $driver = Mockery::mock(MatchScoreboardOcrDriverInterface::class);
        $driver->shouldReceive('extractFromImages')->once()->andReturn([
            [
                'image_index' => 0,
                'lines'       => [
                    ['column' => 'summary', 'raw_text' => 'REXeIGL 11 eliminations', 'ign_guess' => 'REX sc IGL', 'finishes' => 11, 'detected_rank' => 3],
                    ['column' => 'summary', 'raw_text' => 'uF KSC Rock 2 eliminations', 'ign_guess' => 'uF KSC Rock', 'finishes' => 2, 'detected_rank' => null],
                ],
            ],
        ]);

        $upload = $this->makeFakePngUpload('symbols.png');
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);
        $this->app->instance(MatchScoreboardOcrDriverInterface::class, $driver);

        /** @var MatchResultsOcrService $service */
        $service = $this->app->make(MatchResultsOcrService::class);
        $result  = $service->parse(new ParseMatchResultsOcrDTO(78, 10, [$upload], 1));
        @unlink($upload->getPathname());

        $this->assertCount(1, $result['matched_teams']);
        $this->assertSame(13, $result['matched_teams'][0]['kills']);
        $this->assertSame(1, $result['matched_teams'][0]['players'][0]['player_id']);
        $this->assertSame(2, $result['matched_teams'][0]['players'][1]['player_id']);
    }

    public function test_request_validates_ocr_driver_enum(): void
    {
        $request = new ParseMatchResultsOcrRequest();
        $rules   = $request->rules();
        unset($rules['match_id']);

        $png       = $this->makeFakePngUpload();
        $validator = Validator::make([
            'images' => [$png],
            'driver' => 'unknown_engine',
        ], $rules, $request->messages(), $request->attributes());

        $failed = $validator->fails();
        @unlink($png->getPathname());
        $this->assertTrue($failed);
        $this->assertArrayHasKey('driver', $validator->errors()->toArray());
    }

    public function test_gemini_ocr_driver_parses_structured_vision_json_via_service(): void
    {
        $payload = json_encode([
            'rows' => [
                ['column' => 'summary', 'ign_guess' => 'MES | SHAH', 'finishes' => 9, 'detected_rank' => 3],
                ['column' => 'summary', 'ign_guess' => 'REX ๛ IGL', 'finishes' => 11, 'detected_rank' => null],
            ],
        ], JSON_THROW_ON_ERROR);

        $fakeResponse = GenerateContentResponse::fake([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => $payload]],
                    'role'  => 'model',
                ],
                'finishReason' => 'STOP',
                'index'        => 0,
            ]],
            'usageMetadata' => [
                'promptTokenCount'     => 312,
                'candidatesTokenCount' => 64,
                'totalTokenCount'      => 376,
            ],
        ]);

        $this->app->instance(ClientContract::class, new ClientFake([$fakeResponse]));

        $tournament = new Tournament(['name' => 'Gemini Cup', 'created_by' => 10]);
        $tournament->id = 44;
        $stage = new Stage(['name' => 'Finals', 'tournament_id' => 44]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round(['name' => 'Round 1']);
        $round->setRelation('stage', $stage);

        $team = new Team(['name' => 'MES Esports', 'short_name' => 'MES']);
        $team->id = 33;
        $team->setRelation('pivot', (object) ['slot' => 1]);
        $team->setRelation('players', new EloquentCollection([
            $this->makePlayer(1, 'MES SHAH'),
            $this->makePlayer(2, 'REXIGL'),
        ]));

        $group = new Group(['name' => 'Lobby']);
        $group->setRelation('round', $round);
        $group->setRelation('teams', new EloquentCollection([$team]));
        $match = new GameMatch(['match_number' => 1]);
        $match->id = 88;
        $match->setRelation('group', $group);
        $match->setRelation('teams', new EloquentCollection([$team]));

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(88)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $upload = $this->makeFakePngUpload('gemini-summary.png');

        /** @var MatchResultsOcrService $service */
        $service = $this->app->make(MatchResultsOcrService::class);
        $result  = $service->parse(new ParseMatchResultsOcrDTO(88, 10, [$upload], 1, OcrDriver::Gemini));
        @unlink($upload->getPathname());

        $this->assertSame('gemini', $result['stats']['engine']);
        $this->assertCount(1, $result['matched_teams']);
        $this->assertSame(3, $result['matched_teams'][0]['rank']);
        $this->assertSame(20, $result['matched_teams'][0]['kills']);
    }

    public function test_gemini_driver_throws_clear_exception_when_api_key_missing(): void
    {
        config(['gemini.api_key' => null]);
        app()->forgetInstance(ClientContract::class);

        $driver = new GeminiScoreboardOcrDriver();
        $upload = $this->makeFakePngUpload('missing-key.png');

        $this->expectException(MatchException::class);
        $this->expectExceptionMessage('Google Gemini API key is not configured');

        try {
            $driver->extractFromImages([$upload->getPathname()]);
        } finally {
            @unlink($upload->getPathname());
        }
    }

    public function test_organizer_personal_gemini_key_is_passed_to_driver_and_bypasses_system_quota(): void
    {
        $organizer = new User(['name' => 'Org With Key', 'gemini_api_key' => 'AIzaSyTestPersonalKey1234567890']);
        $organizer->id = 10;

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('findById')->once()->with(10)->andReturn($organizer);
        $this->app->instance(UserRepositoryInterface::class, $userRepo);

        // Even when system daily limit is 0-allowance (full), personal key still works!
        $settingRepo = Mockery::mock(AppSettingRepositoryInterface::class);
        $settingRepo->shouldReceive('getValue')->andReturnUsing(static fn (string $k, ?string $d = null): ?string => $k === 'ai_gemini_daily_limit' ? '1' : $d);
        $this->app->instance(AppSettingRepositoryInterface::class, $settingRepo);

        $usageRepo = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usageRepo->shouldReceive('countSuccessfulRequestsSince')->andReturn(999);
        $usageRepo->shouldReceive('create')->once()->andReturn(new OcrUsageLog());
        $this->app->instance(OcrUsageRepositoryInterface::class, $usageRepo);

        $match = $this->buildMatchGraph(matchId: 55, ownerId: 10);
        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findWithResultRelations')->once()->with(55)->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $geminiMock = Mockery::mock(GeminiScoreboardOcrDriver::class);
        $geminiMock->shouldReceive('extractFromImages')
            ->once()
            ->withArgs(static function (array $paths, array $ctx): bool {
                return ($ctx['api_key'] ?? null) === 'AIzaSyTestPersonalKey1234567890';
            })
            ->andReturn([[
                'image_index' => 0,
                'lines'       => [
                    ['column' => 'left', 'raw_text' => 'RaZaOP 4 finishes', 'ign_guess' => 'RaZaOP', 'finishes' => 4, 'detected_rank' => 1],
                ],
                'usage'       => ['prompt_tokens' => 100, 'candidates_tokens' => 20, 'total_tokens' => 120],
            ]]);
        $this->app->instance(GeminiScoreboardOcrDriver::class, $geminiMock);

        $upload = $this->makeFakePngUpload('personal-key.png');

        /** @var MatchResultsOcrService $service */
        $service = $this->app->make(MatchResultsOcrService::class);
        $result  = $service->parse(new ParseMatchResultsOcrDTO(55, 10, [$upload], 1, OcrDriver::Gemini));
        @unlink($upload->getPathname());

        $this->assertSame('personal', $result['stats']['key_source']);
        $this->assertCount(1, $result['matched_teams']);
    }

    public function test_profile_dto_and_resource_handle_gemini_key_without_exposing_secret(): void
    {
        $dtoSet = UpdateProfileDTO::fromRequest([
            'name'           => 'Org User',
            'username'       => 'org_user',
            'gemini_api_key' => 'AIzaSySecretTestKeyValue9876',
        ]);
        $this->assertSame('AIzaSySecretTestKeyValue9876', $dtoSet->toArray()['gemini_api_key']);

        $dtoBlank = UpdateProfileDTO::fromRequest([
            'name'           => 'Org User',
            'gemini_api_key' => '',
        ]);
        $this->assertArrayNotHasKey('gemini_api_key', $dtoBlank->toArray());

        $dtoClear = UpdateProfileDTO::fromRequest([
            'name'                 => 'Org User',
            'clear_gemini_api_key' => true,
        ]);
        $this->assertArrayHasKey('gemini_api_key', $dtoClear->toArray());
        $this->assertNull($dtoClear->toArray()['gemini_api_key']);

        $user = new User(['name' => 'Org User', 'email' => 'o@x.gg', 'gemini_api_key' => 'AIzaSySecretTestKeyValue9876']);
        $user->id = 1;
        $user->setRelation('roles', new EloquentCollection());
        $resource = (new ProfileResource($user))->resolve();

        $this->assertTrue($resource['has_gemini_api_key']);
        $this->assertStringStartsWith('AIzaSy', (string) $resource['gemini_api_key_masked']);
        $this->assertStringEndsWith('9876', (string) $resource['gemini_api_key_masked']);
        $this->assertArrayNotHasKey('gemini_api_key', $resource);
    }

    public function test_organizer_can_save_personal_gemini_key_via_modal_endpoint(): void
    {
        $this->withoutMiddleware([RoleMiddleware::class]);

        $organizer = new User(['name' => 'Org Owner', 'email' => 'owner@tournax.gg']);
        $organizer->id = 42;
        $organizer->setRelation('roles', new EloquentCollection());

        $updatedOrganizer = new User([
            'name'           => 'Org Owner',
            'email'          => 'owner@tournax.gg',
            'gemini_api_key' => 'AIzaSyModalShortcutKey1234',
        ]);
        $updatedOrganizer->id = 42;

        $profileRepo = Mockery::mock(ProfileRepositoryInterface::class);
        $profileRepo->shouldReceive('update')
            ->once()
            ->with(42, ['gemini_api_key' => 'AIzaSyModalShortcutKey1234'])
            ->andReturn($updatedOrganizer);
        $this->app->instance(ProfileRepositoryInterface::class, $profileRepo);

        // Guest should be rejected
        $this->putJson('/organizer/profile/gemini-key', [
            'gemini_api_key' => 'AIzaSySecretTestKeyValue9876',
        ])->assertStatus(401);

        // Short key fails validation cleanly
        $this->actingAs($organizer)
            ->putJson('/organizer/profile/gemini-key', [
                'gemini_api_key' => 'short-key',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['gemini_api_key']);

        $response = $this->actingAs($organizer)
            ->putJson('/organizer/profile/gemini-key', [
                'gemini_api_key' => '  AIzaSyModalShortcutKey1234  ',
            ]);

        $response->assertOk()
            ->assertJson([
                'success'            => true,
                'has_gemini_api_key' => true,
            ]);

        $masked = (string) $response->json('gemini_api_key_masked');
        $this->assertStringStartsWith('AIzaSy', $masked);
        $this->assertStringEndsWith('1234', $masked);
        $this->assertStringNotContainsString('AIzaSyModalShortcutKey1234', (string) $response->getContent());
    }

    public function test_inertia_auth_user_shares_gemini_key_status_without_secret(): void
    {
        $userWithKey = new User([
            'name'           => 'Org Key User',
            'email'          => 'key@tournax.gg',
            'gemini_api_key' => 'AIzaSySharedAuthKey9988',
        ]);
        $userWithKey->id = 77;
        $userWithKey->setRelation('roles', new EloquentCollection());

        $request = \Illuminate\Http\Request::create('/organizer/tournaments/1', 'GET');
        $request->setUserResolver(static fn () => $userWithKey);

        $shared = (new HandleInertiaRequests())->share($request);
        $authUser = $shared['auth']['user'];

        $this->assertTrue(($authUser['has_gemini_api_key'])());
        $masked = ($authUser['gemini_api_key_masked'])();
        $this->assertStringStartsWith('AIzaSy', (string) $masked);
        $this->assertStringEndsWith('9988', (string) $masked);
        $this->assertArrayNotHasKey('gemini_api_key', $authUser);
    }
}

