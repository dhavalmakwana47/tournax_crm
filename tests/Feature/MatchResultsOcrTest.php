<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\ParseMatchResultsOcrDTO;
use App\Enums\RoleEnum;
use App\Exceptions\MatchException;
use App\Http\Requests\Tournament\ParseMatchResultsOcrRequest;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Player;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Services\Ocr\Contracts\MatchScoreboardOcrDriverInterface;
use App\Services\Ocr\RosterIgnMatcher;
use App\Services\Ocr\TesseractScoreboardOcrDriver;
use App\Services\Tournament\MatchResultsOcrService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class MatchResultsOcrTest extends TestCase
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

        $service = new MatchResultsOcrService($matchRepo, $driver, new RosterIgnMatcher());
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

        $driver  = Mockery::mock(MatchScoreboardOcrDriverInterface::class);
        $service = new MatchResultsOcrService($matchRepo, $driver, new RosterIgnMatcher());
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

        $upload  = $this->makeFakePngUpload('noisy-clan.png');
        $service = new MatchResultsOcrService($matchRepo, $driver, new RosterIgnMatcher());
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

        $upload  = $this->makeFakePngUpload('symbols.png');
        $service = new MatchResultsOcrService($matchRepo, $driver, new RosterIgnMatcher());
        $result  = $service->parse(new ParseMatchResultsOcrDTO(78, 10, [$upload], 1));
        @unlink($upload->getPathname());

        $this->assertCount(1, $result['matched_teams']);
        $this->assertSame(13, $result['matched_teams'][0]['kills']);
        $this->assertSame(1, $result['matched_teams'][0]['players'][0]['player_id']);
        $this->assertSame(2, $result['matched_teams'][0]['players'][1]['player_id']);
    }
}

