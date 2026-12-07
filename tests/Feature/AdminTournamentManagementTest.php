<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\AdminUpdateTournamentStatusDTO;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Enums\TournamentMode;
use App\Enums\TournamentStatus;
use App\Enums\TournamentType;
use App\Exceptions\TournamentException;
use App\Http\Requests\Admin\AdminTournamentFilterRequest;
use App\Http\Requests\Admin\AdminUpdateTournamentStatusRequest;
use App\Models\Game;
use App\Models\Organization;
use App\Models\Tournament;
use App\Models\User;
use App\Repositories\Contracts\GameRepositoryInterface;
use App\Repositories\Contracts\TournamentRepositoryInterface;
use App\Services\Admin\AdminTournamentService;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class AdminTournamentManagementTest extends TestCase
{
    /**
     * @param list<string> $allowedPermissions
     */
    private function fakeUser(string $role, array $allowedPermissions = []): User
    {
        $user = new class extends User {
            public string $assignedRole = '';

            /** @var list<string> */
            public array $allowedPermissions = [];

            public function hasRole($roles, ?string $guard = null): bool
            {
                $targets = is_string($roles) ? explode('|', $roles) : (array) $roles;

                return in_array($this->assignedRole, $targets, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array($this->assignedRole, $flat, true);
            }

            public function getRoleNames(): Collection
            {
                return collect([$this->assignedRole]);
            }

            public function can($abilities, $arguments = []): bool
            {
                return in_array((string) $abilities, $this->allowedPermissions, true);
            }
        };

        $user->assignedRole       = $role;
        $user->allowedPermissions = $allowedPermissions;
        $user->id                 = 1;
        $user->name               = 'Super Admin';
        $user->email              = 'admin@tournax.gg';

        return $user;
    }

    private function suppressSpatiePermissionQueries(): void
    {
        $registrar = $this->app->make(PermissionRegistrar::class);
        $prop      = new \ReflectionProperty($registrar, 'permissions');
        $prop->setAccessible(true);
        $prop->setValue($registrar, new EloquentCollection());

        Gate::before(static fn (User $user, string $ability): bool => $user->can($ability));
    }

    public function test_guests_are_redirected_from_admin_tournament_routes(): void
    {
        $this->get('/admin/tournaments')->assertRedirect('/login');
        $this->get('/admin/tournaments/datatable')->assertRedirect('/login');
        $this->patch('/admin/tournaments/1/status', ['status' => 'live'])->assertRedirect('/login');
        $this->delete('/admin/tournaments/1')->assertRedirect('/login');
    }

    public function test_non_admin_users_cannot_access_admin_tournament_routes(): void
    {
        $organizer = $this->fakeUser(RoleEnum::Organizer->value, [PermissionEnum::TournamentsView->value]);
        $player    = $this->fakeUser(RoleEnum::Player->value, [PermissionEnum::TournamentsView->value]);

        $this->actingAs($organizer)->get('/admin/tournaments')->assertForbidden();
        $this->actingAs($player)->patch('/admin/tournaments/1/status', ['status' => 'live'])->assertForbidden();
        $this->actingAs($organizer)->delete('/admin/tournaments/1')->assertForbidden();
    }

    public function test_requests_enforce_permissions_and_enum_validation(): void
    {
        $permittedAdmin   = $this->fakeUser(RoleEnum::Admin->value, [
            PermissionEnum::TournamentsView->value,
            PermissionEnum::TournamentsEdit->value,
        ]);
        $unpermittedAdmin = $this->fakeUser(RoleEnum::Admin->value, []);

        $filterReq = new AdminTournamentFilterRequest();
        $filterReq->setUserResolver(static fn () => $permittedAdmin);
        $this->assertTrue($filterReq->authorize());

        $deniedFilterReq = new AdminTournamentFilterRequest();
        $deniedFilterReq->setUserResolver(static fn () => $unpermittedAdmin);
        $this->assertFalse($deniedFilterReq->authorize());

        $statusReq = new AdminUpdateTournamentStatusRequest();
        $statusReq->setUserResolver(static fn () => $permittedAdmin);
        $this->assertTrue($statusReq->authorize());

        $rules = $statusReq->rules();
        $this->assertFalse(Validator::make(['status' => TournamentStatus::Live->value], $rules)->fails());
        $this->assertTrue(Validator::make(['status' => 'invalid_status'], $rules)->fails());
    }

    public function test_admin_can_view_tournaments_index_with_sidebar_link_and_filters(): void
    {
        $this->suppressSpatiePermissionQueries();
        $this->withoutMiddleware(PermissionMiddleware::class);

        $admin = $this->fakeUser(RoleEnum::SuperAdmin->value, [
            PermissionEnum::TournamentsView->value,
            PermissionEnum::TournamentsEdit->value,
            PermissionEnum::TournamentsDelete->value,
        ]);

        $game       = new Game(['name' => 'BGMI', 'slug' => 'bgmi']);
        $game->id   = 5;

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);
        $gameRepo->shouldReceive('all')->once()->andReturn(new EloquentCollection([$game]));
        $this->app->instance(GameRepositoryInterface::class, $gameRepo);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn([
            'all'       => 4,
            'draft'     => 1,
            'published' => 1,
            'live'      => 1,
            'completed' => 1,
        ]);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $this->actingAs($admin)
            ->get('/admin/tournaments')
            ->assertOk()
            ->assertSee('Tournaments')
            ->assertSee('/admin/tournaments')
            ->assertSee('BGMI')
            ->assertSee('Published')
            ->assertSee('Completed');
    }

    public function test_admin_can_update_tournament_status_and_rejects_invalid_status(): void
    {
        $this->suppressSpatiePermissionQueries();
        $this->withoutMiddleware(PermissionMiddleware::class);

        $admin = $this->fakeUser(RoleEnum::SuperAdmin->value, [
            PermissionEnum::TournamentsEdit->value,
        ]);

        $organizer = new User(['name' => 'Org Owner', 'email' => 'org@tournax.gg']);
        $organizer->id = 9;
        $organizer->setRelation('organization', new Organization(['name' => 'Apex Esports']));

        $game     = new Game(['name' => 'BGMI']);
        $game->id = 3;

        $existing = new Tournament([
            'game_id'         => 3,
            'name'            => 'Winter Cup',
            'slug'            => 'winter-cup-abc',
            'mode'            => TournamentMode::Squad,
            'tournament_type' => TournamentType::BattleRoyale,
            'status'          => TournamentStatus::Published,
            'max_teams'       => 16,
            'created_by'      => 9,
        ]);
        $existing->id = 10;

        $updated = clone $existing;
        $updated->status = TournamentStatus::Live;
        $updated->setRelation('game', $game);
        $updated->setRelation('creator', $organizer);

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(10)->andReturn($existing);
        $tournamentRepo->shouldReceive('updateStatus')
            ->once()
            ->with($existing, TournamentStatus::Live)
            ->andReturn($updated);
        $tournamentRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn([
            'all'       => 1,
            'draft'     => 0,
            'published' => 0,
            'live'      => 1,
            'completed' => 0,
        ]);
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        // Invalid status must fail validation
        $this->actingAs($admin)
            ->patchJson('/admin/tournaments/10/status', ['status' => 'cancelled'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('status');

        // Valid status succeeds
        $this->actingAs($admin)
            ->patchJson('/admin/tournaments/10/status', ['status' => TournamentStatus::Live->value])
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.status', 'live')
            ->assertJsonPath('statusCounts.live', 1);
    }

    public function test_admin_can_delete_tournament_and_handles_missing_tournament(): void
    {
        $this->suppressSpatiePermissionQueries();
        $this->withoutMiddleware(PermissionMiddleware::class);

        $admin = $this->fakeUser(RoleEnum::SuperAdmin->value, [
            PermissionEnum::TournamentsDelete->value,
        ]);

        $tournament = new Tournament([
            'name'   => 'Summer Showdown',
            'slug'   => 'summer-showdown-xyz',
            'status' => TournamentStatus::Draft,
        ]);
        $tournament->id = 25;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(25)->andReturn($tournament);
        $tournamentRepo->shouldReceive('delete')->once()->with($tournament);
        $tournamentRepo->shouldReceive('countAllGroupedByStatus')->once()->andReturn([
            'all'       => 0,
            'draft'     => 0,
            'published' => 0,
            'live'      => 0,
            'completed' => 0,
        ]);
        $tournamentRepo->shouldReceive('findById')->once()->with(999)->andThrow(new ModelNotFoundException());
        $this->app->instance(TournamentRepositoryInterface::class, $tournamentRepo);

        $this->actingAs($admin)
            ->deleteJson('/admin/tournaments/25')
            ->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('message', "Tournament 'Summer Showdown' deleted successfully.");

        $this->actingAs($admin)
            ->deleteJson('/admin/tournaments/999')
            ->assertStatus(404)
            ->assertJsonPath('success', false);
    }

    public function test_service_throws_custom_exception_when_delete_fails(): void
    {
        $tournament = new Tournament(['name' => 'Broken Cup']);
        $tournament->id = 77;

        $tournamentRepo = Mockery::mock(TournamentRepositoryInterface::class);
        $tournamentRepo->shouldReceive('findById')->once()->with(77)->andReturn($tournament);
        $tournamentRepo->shouldReceive('delete')->once()->with($tournament)->andThrow(new \RuntimeException('DB error'));

        $gameRepo = Mockery::mock(GameRepositoryInterface::class);

        $service = new AdminTournamentService($tournamentRepo, $gameRepo);

        $this->expectException(TournamentException::class);
        $this->expectExceptionMessage('Failed to delete tournament: DB error');

        $service->deleteTournament(77, 1);
    }

    public function test_update_status_dto_parses_enum(): void
    {
        $dto = AdminUpdateTournamentStatusDTO::fromRequest(['status' => 'completed']);

        $this->assertSame(TournamentStatus::Completed, $dto->status);
    }
}

