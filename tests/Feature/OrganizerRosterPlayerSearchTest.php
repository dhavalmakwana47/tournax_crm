<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\DTOs\CreatePlayerDTO;
use App\Enums\RoleEnum;
use App\Http\Requests\Tournament\PlayerSearchRequest;
use App\Http\Requests\Tournament\StoreWebPlayerRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Facades\Validator;
use Mockery;
use Tests\TestCase;

class OrganizerRosterPlayerSearchTest extends TestCase
{
    public function test_guest_cannot_search_registered_players(): void
    {
        $this->get('/organizer/players/search?q=scout')->assertRedirect('/login');
    }

    public function test_player_search_request_requires_at_least_two_characters(): void
    {
        $rules = (new PlayerSearchRequest())->rules();

        $tooShort = Validator::make(['q' => 'a'], $rules);
        $this->assertTrue($tooShort->fails());

        $valid = Validator::make(['q' => 'sc'], $rules);
        $this->assertFalse($valid->fails());
    }

    public function test_authenticated_organizer_can_search_registered_players_for_roster(): void
    {
        $organizer = new class extends User {
            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array(RoleEnum::Organizer->value, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array(RoleEnum::Organizer->value, $flat, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([RoleEnum::Organizer->value]);
            }
        };
        $organizer->id = 10;

        $matchedPlayer = new User([
            'name'     => 'Tanmay Singh',
            'username' => 'scoutop',
            'email'    => 'scout@example.com',
        ]);
        $matchedPlayer->id = 77;

        $userRepo = Mockery::mock(UserRepositoryInterface::class);
        $userRepo->shouldReceive('searchPlayers')
            ->once()
            ->with('scout')
            ->andReturn(new EloquentCollection([$matchedPlayer]));

        $this->app->instance(UserRepositoryInterface::class, $userRepo);

        $response = $this->actingAs($organizer)->getJson('/organizer/players/search?q=scout');

        $response->assertOk()
            ->assertJson([
                'success' => true,
                'data'    => [
                    [
                        'id'       => 77,
                        'name'     => 'Tanmay Singh',
                        'username' => 'scoutop',
                        'email'    => 'scout@example.com',
                    ],
                ],
            ]);
    }

    public function test_store_web_player_request_exposes_user_id_rule_and_dto_maps_user_id(): void
    {
        $rules = (new StoreWebPlayerRequest())->rules();
        $this->assertArrayHasKey('user_id', $rules);

        $linkedDto = CreatePlayerDTO::fromArray([
            'user_id'  => '77',
            'name'     => 'ScoutOP',
            'game_uid' => '512349876',
            'role'     => 'igl',
            'country'  => 'IN',
        ], teamId: 12, userId: 10);

        $this->assertSame(77, $linkedDto->userId);
        $this->assertSame(12, $linkedDto->teamId);
        $this->assertSame(10, $linkedDto->addedBy);

        $manualDto = CreatePlayerDTO::fromArray([
            'name' => 'ManualPlayer',
        ], teamId: 12, userId: 10);

        $this->assertNull($manualDto->userId);
    }
}

