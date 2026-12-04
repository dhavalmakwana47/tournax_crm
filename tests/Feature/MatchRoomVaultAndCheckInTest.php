<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\CreateMatchDTO;
use App\DTOs\Player\TournamentCheckInDTO;
use App\Enums\MatchStatus;
use App\Enums\TournamentStatus;
use App\Enums\TournamentTeamStatus;
use App\Exceptions\PlayerCheckInException;
use App\Http\Requests\Tournament\UpdateMatchRoomRequest;
use App\Models\GameMatch;
use App\Models\Group;
use App\Models\Round;
use App\Models\Stage;
use App\Models\Team;
use App\Models\Tournament;
use App\Models\TournamentSetting;
use App\Models\TournamentTeam;
use App\Models\User;
use App\Repositories\Contracts\MatchRepositoryInterface;
use App\Repositories\Contracts\PlayerCheckInRepositoryInterface;
use App\Services\Player\MatchRoomVaultFormatter;
use App\Services\Player\PlayerCheckInService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Validation\PresenceVerifierInterface;
use Mockery;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class MatchRoomVaultAndCheckInTest extends TestCase
{
    public function test_guests_and_non_players_cannot_check_in(): void
    {
        $this->post('/player/tournaments/check-in', [])->assertRedirect(route('portal.login'));

        $organizer = new class extends User {
            public function hasAnyRole(...$roles): bool
            {
                return false;
            }

            public function hasRole($roles, ?string $guard = null): bool
            {
                return false;
            }
        };
        $organizer->id = 44;
        $organizer->setRelation('roles', new EloquentCollection());

        $this->actingAs($organizer)
            ->post('/player/tournaments/check-in', ['tournament_id' => 1, 'team_id' => 2])
            ->assertForbidden();
    }

    public function test_room_vault_gates_room_id_and_password_until_published_and_checked_in(): void
    {
        $formatter = new MatchRoomVaultFormatter();

        $tournamentWithCheckIn = new Tournament(['status' => TournamentStatus::Live]);
        $tournamentWithCheckIn->id = 10;
        $tournamentWithCheckIn->setRelation('settings', new TournamentSetting(['check_in_enabled' => true]));

        $matchUnpublished = new GameMatch([
            'status'        => MatchStatus::Scheduled,
            'room_id'       => '998877',
            'room_password' => 'SECRET',
        ]);

        $approvedEntry = new TournamentTeam([
            'tournament_id' => 10,
            'team_id'       => 20,
            'status'        => TournamentTeamStatus::Approved,
        ]);

        $hidden = $formatter->format($matchUnpublished, $tournamentWithCheckIn, $approvedEntry);
        $this->assertFalse($hidden['roomPublished']);
        $this->assertFalse($hidden['canViewRoom']);
        $this->assertNull($hidden['roomId']);
        $this->assertNull($hidden['roomPassword']);
        $this->assertTrue($hidden['canCheckIn']);

        $matchPublished = new GameMatch([
            'status'            => MatchStatus::Live,
            'room_id'           => '998877',
            'room_password'     => 'SECRET',
            'room_published_at' => Carbon::now(),
        ]);

        $lockedForUncheckedTeam = $formatter->format($matchPublished, $tournamentWithCheckIn, $approvedEntry);
        $this->assertTrue($lockedForUncheckedTeam['roomPublished']);
        $this->assertTrue($lockedForUncheckedTeam['canCheckIn']);
        $this->assertFalse($lockedForUncheckedTeam['canViewRoom']);
        $this->assertNull($lockedForUncheckedTeam['roomId']);
        $this->assertNull($lockedForUncheckedTeam['roomPassword']);

        $checkedInEntry = new TournamentTeam([
            'tournament_id' => 10,
            'team_id'       => 20,
            'status'        => TournamentTeamStatus::CheckedIn,
        ]);

        $unlocked = $formatter->format($matchPublished, $tournamentWithCheckIn, $checkedInEntry);
        $this->assertTrue($unlocked['isCheckedIn']);
        $this->assertFalse($unlocked['canCheckIn']);
        $this->assertTrue($unlocked['canViewRoom']);
        $this->assertSame('998877', $unlocked['roomId']);
        $this->assertSame('SECRET', $unlocked['roomPassword']);

        $tournamentNoCheckIn = new Tournament(['status' => TournamentStatus::Published]);
        $tournamentNoCheckIn->id = 11;
        $tournamentNoCheckIn->setRelation('settings', new TournamentSetting(['check_in_enabled' => false]));

        $unlockedNoCheckIn = $formatter->format($matchPublished, $tournamentNoCheckIn, $approvedEntry);
        $this->assertTrue($unlockedNoCheckIn['canViewRoom']);
        $this->assertSame('998877', $unlockedNoCheckIn['roomId']);
    }

    public function test_player_check_in_endpoint_transitions_entry_to_checked_in_and_blocks_unauthorized_users(): void
    {
        $user = new User(['name' => 'Aarav', 'email' => 'aarav@tournax.test']);
        $user->id = 77;
        $user->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament(['status' => TournamentStatus::Published]);
        $tournament->id = 55;
        $tournament->setRelation('settings', new TournamentSetting(['check_in_enabled' => true]));

        $team = new Team(['name' => 'Apex Squad', 'short_name' => 'APX']);
        $team->id = 88;

        $entry = new TournamentTeam(['tournament_id' => 55, 'team_id' => 88, 'status' => TournamentTeamStatus::Approved]);
        $entry->setRelation('team', $team);

        $checkedEntry = new TournamentTeam(['tournament_id' => 55, 'team_id' => 88, 'status' => TournamentTeamStatus::CheckedIn]);
        $checkedEntry->setRelation('team', $team);

        $repo = Mockery::mock(PlayerCheckInRepositoryInterface::class);
        $repo->shouldReceive('findTournamentWithSettingsOrFail')->once()->with(55)->andReturn($tournament);
        $repo->shouldReceive('userCanManageTeamCheckIn')->once()->with(77, 88, 55)->andReturn(true);
        $repo->shouldReceive('findEntryOrFail')->once()->with(55, 88)->andReturn($entry);
        $repo->shouldReceive('markCheckedIn')->once()->with($entry)->andReturn($checkedEntry);

        $this->app->instance(PlayerCheckInRepositoryInterface::class, $repo);

        $presence = Mockery::mock(PresenceVerifierInterface::class);
        $presence->shouldReceive('getCount')->once()->with('tournaments', 'id', 55, null, null, [])->andReturn(1);
        $presence->shouldReceive('getCount')->once()->with('teams', 'id', 88, null, null, [])->andReturn(1);
        $this->app->make('validator')->setPresenceVerifier($presence);

        $this->actingAs($user)
            ->withoutMiddleware(RoleMiddleware::class)
            ->from('/player/matches')
            ->post('/player/tournaments/check-in', ['tournament_id' => 55, 'team_id' => 88])
            ->assertRedirect('/player/matches')
            ->assertSessionHas('success');

        $unauthorizedRepo = Mockery::mock(PlayerCheckInRepositoryInterface::class);
        $unauthorizedRepo->shouldReceive('findTournamentWithSettingsOrFail')->once()->with(55)->andReturn($tournament);
        $unauthorizedRepo->shouldReceive('userCanManageTeamCheckIn')->once()->with(999, 88, 55)->andReturn(false);

        $this->expectException(PlayerCheckInException::class);
        (new PlayerCheckInService($unauthorizedRepo))->checkIn(999, new TournamentCheckInDTO(55, 88));
    }

    public function test_organizer_can_publish_room_credentials_and_create_match_dto_preserves_room_fields(): void
    {
        $dto = CreateMatchDTO::fromArray([
            'match_number'  => 1,
            'name'          => 'Match 1',
            'map'           => 'Erangel',
            'room_id'       => ' 4829104 ',
            'room_password' => ' TX99 ',
            'publish_room'  => true,
        ], 12);

        $this->assertSame('4829104', $dto->roomId);
        $this->assertSame('TX99', $dto->roomPassword);
        $this->assertNotNull($dto->roomPublishedAt);

        $organizer = new User(['name' => 'Org', 'email' => 'org@tournax.test']);
        $organizer->id = 15;
        $organizer->setRelation('roles', new EloquentCollection());

        $tournament = new Tournament(['created_by' => 15]);
        $tournament->id = 30;
        $stage = new Stage(['tournament_id' => 30]);
        $stage->setRelation('tournament', $tournament);
        $round = new Round([]);
        $round->setRelation('stage', $stage);
        $group = new Group([]);
        $group->setRelation('round', $round);

        $match = new GameMatch([
            'match_number'  => 1,
            'name'          => 'Match 1',
            'room_id'       => null,
            'room_password' => null,
        ]);
        $match->id = 500;
        $match->setRelation('group', $group);

        $matchRepo = Mockery::mock(MatchRepositoryInterface::class);
        $matchRepo->shouldReceive('findById')->once()->with(500)->andReturn($match);
        $matchRepo->shouldReceive('update')
            ->once()
            ->with($match, Mockery::on(fn (array $data): bool => $data['room_id'] === '4829104'
                && $data['room_password'] === 'TX99'
                && $data['room_published_at'] !== null))
            ->andReturn($match);
        $this->app->instance(MatchRepositoryInterface::class, $matchRepo);

        $formRequest = new class extends UpdateMatchRoomRequest {
            public function authorize(): bool
            {
                return true;
            }

            public function rules(): array
            {
                return [
                    'match_id'      => ['required', 'integer'],
                    'room_id'       => ['nullable', 'string', 'max:64'],
                    'room_password' => ['nullable', 'string', 'max:64'],
                    'publish_room'  => ['required', 'boolean'],
                ];
            }
        };
        $this->app->bind(UpdateMatchRoomRequest::class, fn () => $formRequest);

        $this->actingAs($organizer)
            ->withoutMiddleware(RoleMiddleware::class)
            ->from('/organizer/tournaments/30')
            ->patch('/organizer/matches/room', [
                'match_id'      => 500,
                'room_id'       => '4829104',
                'room_password' => 'TX99',
                'publish_room'  => true,
            ])
            ->assertRedirect('/organizer/tournaments/30')
            ->assertSessionHas('success');
    }
}

