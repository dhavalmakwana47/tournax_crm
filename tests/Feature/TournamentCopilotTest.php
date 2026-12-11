<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\Ocr\LogOcrUsageDTO;
use App\DTOs\Tournament\GenerateTournamentCopilotDTO;
use App\Enums\AiFeature;
use App\Enums\OcrUsageStatus;
use App\Enums\RoleEnum;
use App\Enums\TournamentCopilotTone;
use App\Exceptions\TournamentCopilotException;
use App\Http\Requests\Tournament\GenerateTournamentSetupRequest;
use App\Models\Game;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\OcrUsageLog;
use App\Models\Player;
use App\Models\PointSystem;
use App\Models\PointSystemRule;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\AppSettingRepositoryInterface;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\GroupRepositoryInterface;
use App\Repositories\Contracts\OcrUsageRepositoryInterface;
use App\Repositories\Contracts\PlanQuotaRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\Ai\GeminiClientFactoryInterface;
use App\Services\Tournament\TournamentCopilotService;
use Gemini\Contracts\ClientContract;
use Gemini\Responses\GenerativeModel\GenerateContentResponse;
use Gemini\Testing\ClientFake;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class TournamentCopilotTest extends TestCase
{
    private const PERSONAL_KEY = 'AIzaSyPersonalCopilotKey123456';

    protected function setUp(): void
    {
        parent::setUp();

        $settings = Mockery::mock(AppSettingRepositoryInterface::class);
        $settings->shouldReceive('getValue')->andReturnUsing(static fn (string $key, ?string $default = null): ?string => $default);
        $this->app->instance(AppSettingRepositoryInterface::class, $settings);

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(0)->byDefault();
        $usage->shouldReceive('sumTokensSince')->andReturn(0)->byDefault();
        $usage->shouldReceive('create')->andReturn(new OcrUsageLog)->byDefault();
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('findById')->andReturn(null)->byDefault();
        $this->app->instance(UserRepositoryInterface::class, $users);

        $plans = Mockery::mock(PlanQuotaRepositoryInterface::class);
        $plans->shouldReceive('findActiveUserSubscription')->andReturnNull()->byDefault();
        $plans->shouldReceive('findPlanBySlug')->andReturnNull()->byDefault();
        $plans->shouldReceive('countActiveTournamentsForOrganizer')->andReturn(0)->byDefault();
        $this->app->instance(PlanQuotaRepositoryInterface::class, $plans);

        $tournaments = Mockery::mock(TournamentRepositoryInterface::class);
        $tournaments->shouldReceive('listOwnedNameIndex')->andReturn(new EloquentCollection)->byDefault();
        $tournaments->shouldReceive('findOwnedById')->andReturn(null)->byDefault();
        $this->app->instance(TournamentRepositoryInterface::class, $tournaments);

        $teams = Mockery::mock(TeamRepositoryInterface::class);
        $teams->shouldReceive('getByTournament')->andReturn(new EloquentCollection)->byDefault();
        $this->app->instance(TeamRepositoryInterface::class, $teams);

        $groups = Mockery::mock(GroupRepositoryInterface::class);
        $groups->shouldReceive('firstAssignmentsByTeamForTournament')->andReturn([])->byDefault();
        $this->app->instance(GroupRepositoryInterface::class, $groups);
    }

    public function test_guests_and_non_organizers_are_rejected(): void
    {
        $this->post('/organizer/tournaments/copilot/generate', ['prompt' => 'A full BGMI squad scrim with finals'])
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->actingAs($this->fakePlayer())
            ->postJson('/organizer/tournaments/copilot/generate', [
                'prompt' => 'A full BGMI squad scrim with finals',
            ])
            ->assertForbidden();
    }

    public function test_request_validation_rejects_short_empty_prompts_and_invalid_tones(): void
    {
        $request = new GenerateTournamentSetupRequest;
        $rules = $request->rules();
        unset($rules['game_id']);

        $empty = Validator::make(
            ['prompt' => '', 'tone' => 'competitive'],
            $rules,
            $request->messages(),
            $request->attributes(),
        );
        $this->assertTrue($empty->fails());
        $this->assertArrayHasKey('prompt', $empty->errors()->toArray());

        $short = Validator::make(
            ['prompt' => 'too short', 'tone' => 'silly'],
            $rules,
            $request->messages(),
            $request->attributes(),
        );
        $this->assertTrue($short->fails());
        $this->assertArrayHasKey('prompt', $short->errors()->toArray());
        $this->assertArrayHasKey('tone', $short->errors()->toArray());

        $this->actingAs($this->fakeOrganizer())
            ->postJson('/organizer/tournaments/copilot/generate', [
                'prompt' => 'short',
                'tone' => 'silly',
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['prompt', 'tone']);
    }

    public function test_service_parses_gemini_json_and_clamps_to_the_free_plan(): void
    {
        $this->bindGames();
        $this->bindGeminiClient(new ClientFake([$this->fakeGeminiResponse($this->validPayload())]));

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(0);
        $usage->shouldReceive('sumTokensSince')->andReturn(0);
        $usage->shouldReceive('create')->once()->with(Mockery::on(function (LogOcrUsageDTO $dto): bool {
            return $dto->feature === AiFeature::TournamentCopilot
                && $dto->status === OcrUsageStatus::Success
                && $dto->keySource === 'system'
                && $dto->totalTokens === 376
                && $dto->matchId === null;
        }))->andReturn(new OcrUsageLog);
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $result = $this->app->make(TournamentCopilotService::class)->generate(
            new GenerateTournamentCopilotDTO(
                prompt: '64 BGMI squads, 4 groups of 16, PMGC points, no emulators',
                gameId: null,
                startDate: '2026-12-20T18:00',
                tone: TournamentCopilotTone::Competitive,
            ),
            10,
        );

        $tournament = $result->tournament;
        $this->assertSame(7, $tournament['game_id']);
        $this->assertSame('squad', $tournament['mode']);
        $this->assertSame('battle_royale', $tournament['tournament_type']);
        $this->assertSame('combined', $tournament['leaderboard_type']);
        $this->assertSame(32, $tournament['max_teams']);
        $this->assertSame(4, $tournament['max_players_per_team']);
        $this->assertTrue($tournament['check_in_enabled']);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}$/', $tournament['start_date']);
        $this->assertTrue($tournament['registration_start'] <= $tournament['registration_end']);
        $this->assertTrue($tournament['registration_end'] <= $tournament['start_date']);
        $this->assertTrue($tournament['start_date'] < $tournament['end_date']);
        $this->assertCount(1, $result->stagesBlueprint);
        $this->assertSame('qualifier', $result->stagesBlueprint[0]['stage_type']);
        $this->assertCount(2, $result->stagesBlueprint[0]['rounds']);
        $this->assertSame(1.0, $result->pointSystem['kill_point']);
        $this->assertSame(10, $result->pointSystem['placement_points']['1']);
        $this->assertSame('system', $result->keySource);
        $this->assertCount(2, $result->teamsSeed);
        $this->assertSame('Team Soul', $result->teamsSeed[0]['name']);
        $this->assertSame('Group A', $result->teamsSeed[0]['group_name']);
        $this->assertSame('igl', $result->teamsSeed[0]['players'][0]['role']);
        $this->assertNull($result->teamsSeed[0]['players'][0]['game_uid']);
        $this->assertSame('1234567890', $result->teamsSeed[1]['players'][0]['game_uid']);

        $warningText = strtolower(implode(' ', $result->warnings));
        $this->assertStringContainsString('32', $warningText);
        $this->assertStringContainsString('stage', $warningText);
        $this->assertStringContainsString('group distribution', $warningText);
    }

    public function test_personal_gemini_key_is_forwarded_and_never_leaked(): void
    {
        $organizer = new User([
            'name' => 'Org With Key',
            'gemini_api_key' => self::PERSONAL_KEY,
        ]);
        $organizer->id = 10;

        $users = Mockery::mock(UserRepositoryInterface::class);
        $users->shouldReceive('findById')->once()->with(10)->andReturn($organizer);
        $this->app->instance(UserRepositoryInterface::class, $users);

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(999);
        $usage->shouldReceive('sumTokensSince')->andReturn(999999);
        $usage->shouldReceive('create')->once()->with(Mockery::on(function (LogOcrUsageDTO $dto): bool {
            return $dto->keySource === 'personal'
                && $dto->feature === AiFeature::TournamentCopilot
                && ! str_contains((string) $dto->errorMessage, self::PERSONAL_KEY);
        }))->andReturn(new OcrUsageLog);
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $settings = Mockery::mock(AppSettingRepositoryInterface::class);
        $settings->shouldReceive('getValue')->andReturnUsing(static function (string $key, ?string $default = null): ?string {
            return $key === 'ai_gemini_daily_limit' ? '1' : $default;
        });
        $this->app->instance(AppSettingRepositoryInterface::class, $settings);

        $this->bindGames();
        $client = new ClientFake([$this->fakeGeminiResponse($this->validPayload())]);
        $factory = Mockery::mock(GeminiClientFactoryInterface::class);
        $factory->shouldReceive('make')->once()->with(self::PERSONAL_KEY)->andReturn($client);
        $this->app->instance(GeminiClientFactoryInterface::class, $factory);

        $response = $this->actingAs($this->fakeOrganizer())
            ->postJson('/organizer/tournaments/copilot/generate', [
                'prompt' => '64 BGMI squads, 4 groups of 16, PMGC points, no emulators',
                'tone' => 'competitive',
            ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.key_source', 'personal')
            ->assertJsonPath('data.tournament.max_teams', 32);

        $this->assertStringNotContainsString(self::PERSONAL_KEY, $response->getContent());
    }

    public function test_copy_prompt_clones_full_format_teams_and_players(): void
    {
        $this->bindGames();

        $source = new Tournament([
            'name' => 'Chennai Esports Global Championship 2026',
            'description' => 'South India invitational',
            'created_by' => 10,
            'game_id' => 7,
            'mode' => 'squad',
            'tournament_type' => 'battle_royale',
            'max_teams' => 16,
            'max_players_per_team' => 4,
            'start_date' => '2026-11-01 18:00:00',
            'end_date' => '2026-11-03 22:00:00',
        ]);
        $source->id = 88;

        $settings = new TournamentSetting([
            'registration_start' => '2026-10-20 10:00:00',
            'registration_end' => '2026-10-31 18:00:00',
            'check_in_enabled' => true,
            'allow_substitute' => true,
            'auto_qualify' => false,
            'leaderboard_type' => 'combined',
            'rules' => "1. No emulators.\n2. Check-in required.",
        ]);
        $source->setRelation('settings', $settings);
        $source->setRelation('game', new Game(['name' => 'BGMI', 'slug' => 'bgmi']));

        $pointSystem = new PointSystem([
            'name' => 'Chennai PMGC',
            'kill_point' => 1.5,
        ]);
        $pointSystem->setRelation('rules', new EloquentCollection([
            new PointSystemRule(['placement' => 1, 'placement_points' => 12]),
            new PointSystemRule(['placement' => 2, 'placement_points' => 8]),
        ]));

        $groupA = new Group(['name' => 'Group Alpha', 'display_order' => 1]);
        $groupA->setRelation('matches', new EloquentCollection([
            new GameMatch(['match_number' => 1]),
            new GameMatch(['match_number' => 2]),
        ]));
        $groupA->setRelation('pointSystems', new EloquentCollection([$pointSystem]));

        $groupB = new Group(['name' => 'Group Bravo', 'display_order' => 2]);
        $groupB->setRelation('matches', new EloquentCollection([
            new GameMatch(['match_number' => 1]),
        ]));
        $groupB->setRelation('pointSystems', new EloquentCollection);

        $round = new Round(['name' => 'Week 1', 'round_number' => 1, 'number_of_groups' => 2]);
        $round->setRelation('groups', new EloquentCollection([$groupA, $groupB]));

        $stage = new Stage([
            'name' => 'League Stage',
            'stage_type' => 'league',
            'order' => 1,
        ]);
        $stage->setRelation('rounds', new EloquentCollection([$round]));
        $source->setRelation('stages', new EloquentCollection([$stage]));

        $index = new Tournament(['name' => 'Chennai Esports Global Championship 2026', 'created_by' => 10]);
        $index->id = 88;

        $team = new Team(['name' => 'Team Soul', 'short_name' => 'SOUL']);
        $team->id = 501;
        $player = new Player(['name' => 'RaZaOP', 'game_uid' => '9876543210', 'role' => 'igl']);
        $team->setRelation('players', new EloquentCollection([$player]));

        $tournaments = Mockery::mock(TournamentRepositoryInterface::class);
        $tournaments->shouldReceive('listOwnedNameIndex')->once()->with(10)->andReturn(new EloquentCollection([$index]));
        $tournaments->shouldReceive('findOwnedById')->once()->with(10, 88)->andReturn($source);
        $this->app->instance(TournamentRepositoryInterface::class, $tournaments);

        $teams = Mockery::mock(TeamRepositoryInterface::class);
        $teams->shouldReceive('getByTournament')->once()->with(88)->andReturn(new EloquentCollection([$team]));
        $this->app->instance(TeamRepositoryInterface::class, $teams);

        $groups = Mockery::mock(GroupRepositoryInterface::class);
        $groups->shouldReceive('firstAssignmentsByTeamForTournament')->once()->with(88)->andReturn([
            501 => [
                'group_name' => 'Group Alpha',
                'stage_order' => 1,
                'round_number' => 1,
                'seed' => 1,
            ],
        ]);
        $this->app->instance(GroupRepositoryInterface::class, $groups);

        $factory = Mockery::mock(GeminiClientFactoryInterface::class);
        $factory->shouldNotReceive('make');
        $this->app->instance(GeminiClientFactoryInterface::class, $factory);

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(0);
        $usage->shouldReceive('sumTokensSince')->andReturn(0);
        $usage->shouldReceive('create')->once()->with(Mockery::on(static function (LogOcrUsageDTO $dto): bool {
            return $dto->model === 'tournax-local-clone'
                && $dto->status === OcrUsageStatus::Success
                && $dto->feature === AiFeature::TournamentCopilot;
        }))->andReturn(new OcrUsageLog);
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $result = $this->app->make(TournamentCopilotService::class)->generate(
            new GenerateTournamentCopilotDTO(
                prompt: 'copy Chennai Esports Global Championship 2026',
                gameId: null,
                startDate: null,
                tone: TournamentCopilotTone::Competitive,
            ),
            10,
        );

        $this->assertSame('Chennai Esports Global Championship 2026', $result->tournament['name']);
        $this->assertSame('squad', $result->tournament['mode']);
        $this->assertTrue($result->tournament['check_in_enabled']);
        $this->assertSame('League Stage', $result->stagesBlueprint[0]['name']);
        $this->assertSame('league', $result->stagesBlueprint[0]['stage_type']);
        $this->assertSame(2, $result->stagesBlueprint[0]['rounds'][0]['number_of_groups']);
        $this->assertSame(2, $result->stagesBlueprint[0]['rounds'][0]['matches_per_group']);
        $this->assertSame('Group Alpha', $result->stagesBlueprint[0]['rounds'][0]['groups'][0]['name']);
        $this->assertSame('Chennai PMGC', $result->pointSystem['name']);
        $this->assertSame(1.5, $result->pointSystem['kill_point']);
        $this->assertSame(12, $result->pointSystem['placement_points']['1']);
        $this->assertCount(1, $result->teamsSeed);
        $this->assertSame('Team Soul', $result->teamsSeed[0]['name']);
        $this->assertSame('Group Alpha', $result->teamsSeed[0]['group_name']);
        $this->assertStringContainsString('Cloned full format', implode(' ', $result->warnings));
    }

    public function test_invalid_gemini_json_throws_tournament_copilot_exception(): void
    {
        $this->bindGames();
        $this->bindGeminiClient(new ClientFake([
            $this->fakeGeminiResponse('not-json'),
        ]));

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(0);
        $usage->shouldReceive('sumTokensSince')->andReturn(0);
        $usage->shouldReceive('create')->once()->with(Mockery::on(function (LogOcrUsageDTO $dto): bool {
            return $dto->status === OcrUsageStatus::Failed
                && $dto->feature === AiFeature::TournamentCopilot;
        }))->andReturn(new OcrUsageLog);
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $this->expectException(TournamentCopilotException::class);
        $this->expectExceptionMessage('unreadable setup');

        $this->app->make(TournamentCopilotService::class)->generate(
            new GenerateTournamentCopilotDTO('Build a 16 team BGMI finals weekend', null, null, null),
            10,
        );
    }

    public function test_copy_intent_without_owned_match_falls_back_to_gemini(): void
    {
        $this->bindGames();
        $this->bindGeminiClient(new ClientFake([$this->fakeGeminiResponse($this->validPayload())]));

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(0);
        $usage->shouldReceive('sumTokensSince')->andReturn(0);
        $usage->shouldReceive('create')->once()->andReturn(new OcrUsageLog);
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $result = $this->app->make(TournamentCopilotService::class)->generate(
            new GenerateTournamentCopilotDTO(
                prompt: 'copy Unknown Championship That Does Not Exist 2099',
                gameId: null,
                startDate: null,
                tone: TournamentCopilotTone::Competitive,
            ),
            10,
        );

        $this->assertSame('BGMI Squad Scrim', $result->tournament['name']);
        $this->assertSame('system', $result->keySource);
    }

    public function test_generate_is_blocked_when_admin_disables_tournament_copilot(): void
    {
        $this->bindGames();

        $settings = Mockery::mock(AppSettingRepositoryInterface::class);
        $settings->shouldReceive('getValue')->andReturnUsing(static function (string $key, ?string $default = null): ?string {
            return $key === 'ai_tournament_copilot_enabled' ? '0' : $default;
        });
        $this->app->instance(AppSettingRepositoryInterface::class, $settings);

        $factory = Mockery::mock(GeminiClientFactoryInterface::class);
        $factory->shouldNotReceive('make');
        $this->app->instance(GeminiClientFactoryInterface::class, $factory);

        $this->expectException(\App\Exceptions\MatchException::class);
        $this->expectExceptionMessage('Tournament Setup Copilot is currently disabled by Admin');

        $this->app->make(TournamentCopilotService::class)->generate(
            new GenerateTournamentCopilotDTO(
                prompt: '16 BGMI squads with PMGC points and no emulators',
                gameId: null,
                startDate: null,
                tone: TournamentCopilotTone::Competitive,
            ),
            10,
        );
    }

    public function test_generate_random_teams_prompt_seeds_and_distributes_roster(): void
    {
        $this->bindGames();

        $payload = $this->validPayload();
        $payload['tournament']['max_teams'] = 100;
        $payload['teams_seed'] = [];
        $payload['stages_blueprint'] = [[
            'name' => 'Stage 1',
            'stage_type' => 'qualifier',
            'order' => 1,
            'rounds' => [[
                'name' => 'Round 1',
                'round_number' => 1,
                'number_of_groups' => 4,
                'matches_per_group' => 2,
            ]],
        ]];
        $this->bindGeminiClient(new ClientFake([$this->fakeGeminiResponse($payload)]));

        $usage = Mockery::mock(OcrUsageRepositoryInterface::class);
        $usage->shouldReceive('countSuccessfulRequestsSince')->andReturn(0);
        $usage->shouldReceive('sumTokensSince')->andReturn(0);
        $usage->shouldReceive('create')->once()->andReturn(new OcrUsageLog);
        $this->app->instance(OcrUsageRepositoryInterface::class, $usage);

        $result = $this->app->make(TournamentCopilotService::class)->generate(
            new GenerateTournamentCopilotDTO(
                prompt: 'create a tournament of 100 teams limit and format should be 5 stage and per stage 2 rounds generate random 100 teams and distributed them in to groups',
                gameId: null,
                startDate: null,
                tone: TournamentCopilotTone::Competitive,
            ),
            10,
        );

        $this->assertSame(32, $result->tournament['max_teams']);
        $this->assertCount(32, $result->teamsSeed);
        $this->assertNotEmpty($result->teamsSeed[0]['name']);
        $this->assertCount(4, $result->teamsSeed[0]['players']);
        $this->assertNotNull($result->teamsSeed[0]['group_name']);
        $groupNames = array_unique(array_map(
            static fn (array $team): string => (string) $team['group_name'],
            $result->teamsSeed,
        ));
        $this->assertGreaterThan(1, count($groupNames));
        $warningText = strtolower(implode(' ', $result->warnings));
        $this->assertStringContainsString('generated', $warningText);
    }

    private function bindGeminiClient(ClientContract $client, ?string $expectedKey = null): void
    {
        $factory = Mockery::mock(GeminiClientFactoryInterface::class);
        if ($expectedKey === null) {
            $factory->shouldReceive('make')->once()->andReturn($client);
        } else {
            $factory->shouldReceive('make')->once()->with($expectedKey)->andReturn($client);
        }
        $this->app->instance(GeminiClientFactoryInterface::class, $factory);
    }

    private function bindGames(): void
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi', 'is_active' => true]);
        $game->id = 7;

        $games = Mockery::mock(GameRepositoryInterface::class);
        $games->shouldReceive('allActive')->andReturn(new EloquentCollection([$game]));
        $this->app->instance(GameRepositoryInterface::class, $games);
    }

    /**
     * @return array<string, mixed>
     */
    private function validPayload(): array
    {
        return [
            'tournament' => [
                'game_id' => 999,
                'game_name' => 'BGMI',
                'name' => 'BGMI Squad Scrim',
                'description' => 'Four groups feed a grand final.',
                'mode' => 'trio',
                'tournament_type' => 'battle_royale',
                'max_teams' => 128,
                'max_players_per_team' => 4,
                'registration_start' => '2026-12-14T10:00',
                'registration_end' => '2026-12-19T16:00',
                'start_date' => '2026-12-20T18:00',
                'end_date' => '2026-12-22T22:00',
                'check_in_enabled' => true,
                'allow_substitute' => false,
                'auto_qualify' => true,
                'leaderboard_type' => 'combined',
                'rules' => "1. No emulators.\n2. Check in 15 minutes early.",
            ],
            'stages_blueprint' => [
                [
                    'name' => 'Group Stage',
                    'stage_type' => 'qualifier',
                    'order' => 1,
                    'rounds' => [
                        ['name' => 'Round 1', 'round_number' => 1, 'number_of_groups' => 4, 'matches_per_group' => 1],
                        ['name' => 'Round 2', 'round_number' => 2, 'number_of_groups' => 4, 'matches_per_group' => 1],
                        ['name' => 'Round 3', 'round_number' => 3, 'number_of_groups' => 2, 'matches_per_group' => 3],
                    ],
                ],
                [
                    'name' => 'Semi Finals',
                    'stage_type' => 'semi_final',
                    'order' => 2,
                    'rounds' => [
                        ['name' => 'Semis', 'round_number' => 1, 'number_of_groups' => 2, 'matches_per_group' => 3],
                    ],
                ],
                [
                    'name' => 'Grand Finals',
                    'stage_type' => 'grand_final',
                    'order' => 3,
                    'rounds' => [
                        ['name' => 'Finals', 'round_number' => 1, 'number_of_groups' => 1, 'matches_per_group' => 3],
                    ],
                ],
            ],
            'point_system' => [
                'name' => 'PMGC Standard',
                'kill_point' => 1,
                'placement_points' => [
                    '1' => 10, '2' => 6, '3' => 5, '4' => 4, '5' => 3, '6' => 2, '7' => 1, '8' => 1,
                    '9' => 0, '10' => 0, '11' => 0, '12' => 0, '13' => 0, '14' => 0, '15' => 0, '16' => 0,
                ],
            ],
            'teams_seed' => [
                [
                    'name' => 'Team Soul',
                    'short_name' => 'SOUL',
                    'group_name' => 'Group A',
                    'stage_order' => 1,
                    'round_number' => 1,
                    'seed' => 1,
                    'players' => [
                        ['name' => 'RaZaOP', 'game_uid' => 'not-digits', 'role' => 'igl'],
                        ['name' => 'iSPY', 'game_uid' => null, 'role' => 'fragger'],
                    ],
                ],
                [
                    'name' => 'GodLike',
                    'short_name' => 'GL',
                    'group_name' => 'Group B',
                    'stage_order' => 1,
                    'round_number' => 1,
                    'players' => [
                        ['name' => 'Jonathan', 'game_uid' => '1234567890', 'role' => 'sniper'],
                    ],
                ],
                [
                    'name' => '',
                    'players' => [],
                ],
            ],
            'warnings' => [],
        ];
    }

    private function fakeGeminiResponse(array|string $payload): GenerateContentResponse
    {
        $text = is_array($payload) ? json_encode($payload, JSON_THROW_ON_ERROR) : $payload;

        return GenerateContentResponse::fake([
            'candidates' => [[
                'content' => [
                    'parts' => [['text' => $text]],
                    'role' => 'model',
                ],
                'finishReason' => 'STOP',
                'index' => 0,
            ]],
            'usageMetadata' => [
                'promptTokenCount' => 312,
                'candidatesTokenCount' => 64,
                'totalTokenCount' => 376,
            ],
        ]);
    }

    private function fakeOrganizer(int $id = 10): User
    {
        $user = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                $items = is_array($roles) ? $roles : [$roles];
                foreach ($items as $role) {
                    if (is_array($role) && $this->hasRole($role, $guard)) {
                        return true;
                    }
                    $value = $role instanceof \BackedEnum ? $role->value : (string) $role;
                    if ($value === RoleEnum::Organizer->value) {
                        return true;
                    }
                }

                return false;
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };

        $user->id = $id;
        $user->name = 'Org Owner';
        $user->email = 'org@tournax.gg';

        return $user;
    }

    private function fakePlayer(): User
    {
        $user = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Player->value]);
            }
        };

        $user->id = 22;
        $user->name = 'Player';
        $user->email = 'player@tournax.gg';

        return $user;
    }
}
