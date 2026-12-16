<?php

declare(strict_types=1);

namespace Tests\Feature\Api;

use App\DTOs\Tournament\SubmitParticipationRequestDTO;
use App\Enums\ParticipationRequestStatusEnum;
use App\Enums\PlayerRole;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Models\Game;
use App\Models\Tournament;
use App\Models\TournamentParticipationRequest;
use App\Models\TournamentSetting;
use App\Models\User;
use App\Repositories\Contracts\PlayerSquadRepositoryInterface;
use App\Repositories\Contracts\PlayerStatsRepositoryInterface;
use App\Repositories\Contracts\TeamRepositoryInterface;
use App\Repositories\Contracts\TournamentParticipationRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Player\PlayerParticipationRequestService;
use App\Services\Player\PlayerSquadService;
use App\Services\Player\PlayerStatsService;
use App\Services\TournamentRegistrationService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Laravel\Sanctum\Sanctum;
use Mockery;
use Tests\TestCase;

class PlayerParticipationRequestApiTest extends TestCase
{
    private function fakePlayer(int $id = 52): User
    {
        $user = new class extends User
        {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Player->value, (array) $roles, true)
                    || $roles === RoleEnum::Player->value;
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = collect($roles)->flatten()->all();

                return in_array(RoleEnum::Player->value, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([RoleEnum::Player->value]);
            }
        };

        $user->id = $id;
        $user->name = 'Karan Player';
        $user->email = 'karan.player@tournax.test';
        $user->setRelation('roles', new EloquentCollection);

        return $user;
    }

    private function makeTournament(): Tournament
    {
        $game = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id = 7;

        $settings = new TournamentSetting([
            'registration_form_enabled' => true,
            'registration_start' => Carbon::now()->subDay(),
            'registration_end' => Carbon::now()->addDays(2),
        ]);

        $tournament = new Tournament([
            'game_id' => 7,
            'name' => 'Chennai Open Cup',
            'slug' => 'chennai-open-cup',
            'status' => TournamentStatus::Published,
            'mode' => TournamentMode::Squad,
            'max_teams' => 16,
            'max_players_per_team' => 2,
        ]);
        $tournament->id = 55;
        $tournament->tournament_teams_count = 2;
        $tournament->setRelation('game', $game);
        $tournament->setRelation('settings', $settings);

        return $tournament;
    }

    private function bindParticipationStack(Tournament $tournament, TournamentParticipationRequest $created): void
    {
        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findPublicRegistrationById')->with(55)->andReturn($tournament)->byDefault();
        $tournamentRepo->shouldReceive('findPublicRegistrationBySlug')->with('chennai-open-cup')->andReturn($tournament)->byDefault();
        $tournamentRepo->shouldReceive('lockForRegistration')->with(55)->andReturn($tournament)->byDefault();
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $teamRepo = Mockery::mock(TeamRepositoryInterface::class);
        $teamRepo->shouldReceive('existsByNameInTournament')->andReturn(false)->byDefault();
        $teamRepo->shouldReceive('isUserRegisteredInTournament')->andReturn(false)->byDefault();
        $this->app->instance(TeamRepositoryInterface::class, $teamRepo);

        $participationRepo = Mockery::mock(TournamentParticipationRepositoryInterface::class);
        $participationRepo->shouldReceive('existsPendingTeamName')->andReturn(false)->byDefault();
        $participationRepo->shouldReceive('existsPendingByUser')->andReturn(false)->byDefault();
        $participationRepo->shouldReceive('findConflictingGameUids')->andReturn([])->byDefault();
        $participationRepo->shouldReceive('existsByReferenceCode')->andReturn(false)->byDefault();
        $participationRepo->shouldReceive('create')->andReturn($created)->byDefault();
        $participationRepo->shouldReceive('getByUser')->with(52)->andReturn(new EloquentCollection([$created]))->byDefault();
        $participationRepo->shouldReceive('findByReferenceInTournament')
            ->with(55, 'TX-ABC123')
            ->andReturn($created)
            ->byDefault();
        $this->app->instance(TournamentParticipationRepositoryInterface::class, $participationRepo);

        $squadRepo = Mockery::mock(PlayerSquadRepositoryInterface::class);
        $squadRepo->shouldReceive('getPresetsForUser')->andReturn(new EloquentCollection)->byDefault();
        $squadRepo->shouldReceive('getTeamsForUser')->andReturn(new EloquentCollection)->byDefault();
        $this->app->instance(PlayerSquadRepositoryInterface::class, $squadRepo);

        $statsRepo = Mockery::mock(PlayerStatsRepositoryInterface::class);
        $statsRepo->shouldReceive('getGameProfilesForUser')->andReturn(new EloquentCollection)->byDefault();
        $this->app->instance(PlayerStatsRepositoryInterface::class, $statsRepo);

        $registration = new TournamentRegistrationService($tournamentRepo, $teamRepo, $participationRepo);
        $this->app->instance(TournamentRegistrationService::class, $registration);
        $this->app->instance(PlayerParticipationRequestService::class, new PlayerParticipationRequestService(
            $participationRepo,
            $registration,
        ));
        $this->app->instance(PlayerStatsService::class, new PlayerStatsService($statsRepo));
        $this->app->instance(PlayerSquadService::class, new PlayerSquadService(
            $squadRepo,
            $this->app->make(PlayerStatsService::class),
        ));

        DB::shouldReceive('transaction')->andReturnUsing(static fn (callable $cb) => $cb())->byDefault();
    }

    public function test_guests_cannot_access_participation_apis(): void
    {
        $this->postJson('/api/v1/player/participation-requests')->assertUnauthorized();
        $this->postJson('/api/v1/player/participation-requests/form', ['tournament_id' => 1])->assertUnauthorized();
        $this->postJson('/api/v1/player/participation-requests/submit', [])->assertUnauthorized();
        $this->postJson('/api/v1/player/participation-requests/lookup', [])->assertUnauthorized();
    }

    public function test_player_can_load_form_submit_list_and_lookup(): void
    {
        $player = $this->fakePlayer();
        $tournament = $this->makeTournament();
        Sanctum::actingAs($player);

        $created = new TournamentParticipationRequest([
            'tournament_id' => 55,
            'user_id' => 52,
            'reference_code' => 'TX-ABC123',
            'team_name' => 'Apex Phantoms',
            'short_name' => 'APX',
            'captain_name' => 'Karan',
            'captain_email' => 'karan.player@tournax.test',
            'players' => [
                ['name' => 'KaranIGL', 'game_uid' => '5111111111', 'role' => 'igl'],
                ['name' => 'NovaFrag', 'game_uid' => '5222222222', 'role' => 'fragger'],
            ],
            'status' => ParticipationRequestStatusEnum::Pending,
        ]);
        $created->id = 91;
        $created->created_at = Carbon::now();
        $created->setRelation('tournament', $tournament);
        $created->setRelation('approvedTeam', null);

        $this->bindParticipationStack($tournament, $created);

        $form = $this->postJson('/api/v1/player/participation-requests/form', [
            'tournament_id' => 55,
        ]);

        $form->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.tournament.id', 55)
            ->assertJsonPath('data.registration_summary.is_open', true);

        $submit = $this->postJson('/api/v1/player/participation-requests/submit', [
            'tournament_id' => 55,
            'team_name' => 'Apex Phantoms',
            'short_name' => 'APX',
            'captain_name' => 'Karan',
            'captain_email' => 'karan.player@tournax.test',
            'players' => [
                ['name' => 'KaranIGL', 'game_uid' => '5111111111', 'role' => PlayerRole::IGL->value],
                ['name' => 'NovaFrag', 'game_uid' => '5222222222', 'role' => PlayerRole::Fragger->value],
            ],
        ]);

        $submit->assertCreated()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.team_name', 'Apex Phantoms')
            ->assertJsonPath('data.reference_code', 'TX-ABC123')
            ->assertJsonPath('data.status', ParticipationRequestStatusEnum::Pending->value);

        $list = $this->postJson('/api/v1/player/participation-requests', [
            'status' => 'pending',
        ]);

        $list->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.counts.pending', 1)
            ->assertJsonPath('data.requests.0.reference_code', 'TX-ABC123');

        $lookup = $this->postJson('/api/v1/player/participation-requests/lookup', [
            'tournament_id' => 55,
            'reference_code' => 'TX-ABC123',
        ]);

        $lookup->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.found', true)
            ->assertJsonPath('data.request.team_name', 'Apex Phantoms');
    }

    public function test_submit_dto_maps_player_payload(): void
    {
        $dto = SubmitParticipationRequestDTO::fromArray([
            'team_name' => 'Apex Phantoms',
            'short_name' => 'apx',
            'captain_name' => 'Karan',
            'captain_email' => 'Karan@Tournax.Test',
            'players' => [
                ['name' => 'KaranIGL', 'game_uid' => '5111111111', 'role' => 'igl'],
            ],
        ], 52);

        $this->assertSame('Apex Phantoms', $dto->teamName);
        $this->assertSame('APX', $dto->shortName);
        $this->assertSame('karan@tournax.test', $dto->captainEmail);
        $this->assertSame(52, $dto->userId);
        $this->assertCount(1, $dto->players);
    }
}
