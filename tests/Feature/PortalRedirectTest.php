<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\User;
use Tests\TestCase;

class PortalRedirectTest extends TestCase
{
    private function fakeUserWithRole(string $role): User
    {
        $user = new class extends User {
            public string $assignedRole = '';

            public function hasRole($roles, ?string $guard = null): bool
            {
                return in_array($this->assignedRole, (array) $roles, true);
            }

            public function hasAnyRole(...$roles): bool
            {
                $flat = is_array($roles[0] ?? null) ? $roles[0] : $roles;

                return in_array($this->assignedRole, $flat, true);
            }

            public function getRoleNames(): \Illuminate\Support\Collection
            {
                return collect([$this->assignedRole]);
            }
        };

        $user->assignedRole = $role;
        $user->id = 1;
        $user->name = 'Test User';
        $user->email = 'test@example.com';

        return $user;
    }

    public function test_authenticated_organizer_visiting_portal_register_redirects_to_organizer_dashboard(): void
    {
        $organizer = $this->fakeUserWithRole(RoleEnum::Organizer->value);

        $response = $this->actingAs($organizer)->get('/portal/register?role=organizer');

        $response->assertRedirect(route('organizer.dashboard'));
    }

    public function test_authenticated_player_visiting_portal_register_redirects_to_player_dashboard(): void
    {
        $player = $this->fakeUserWithRole(RoleEnum::Player->value);

        $response = $this->actingAs($player)->get('/portal/register?role=organizer');

        $response->assertRedirect(route('player.dashboard'));
    }

    public function test_authenticated_admin_visiting_portal_register_redirects_to_admin_dashboard(): void
    {
        $admin = $this->fakeUserWithRole(RoleEnum::Admin->value);

        $response = $this->actingAs($admin)->get('/portal/register?role=organizer');

        $response->assertRedirect(route('dashboard'));
    }

    public function test_vue_public_pages_use_native_anchor_for_blade_admin_dashboard(): void
    {
        $composable = file_get_contents(resource_path('js/Composables/useDashboardDestination.js'));
        $this->assertIsString($composable);
        $this->assertStringContainsString("const BLADE_DASHBOARD_PATH = '/dashboard'", $composable);
        $this->assertStringContainsString('isBladeDashboard', $composable);

        foreach ([
            resource_path('js/Layouts/PublicLayout.vue'),
            resource_path('js/Pages/Welcome.vue'),
            resource_path('js/Pages/Pricing.vue'),
        ] as $file) {
            $contents = file_get_contents($file);
            $this->assertIsString($contents);
            $this->assertStringContainsString('<component', $contents);
            $this->assertStringContainsString("? 'a' : Link", $contents);
            $this->assertStringContainsString('dashboardUrl', $contents);
        }
    }

    public function test_unauthenticated_guests_are_redirected_to_appropriate_login_pages(): void
    {
        $this->get('/player/squads?claim=TXC-UCIP5FKV0Q')
            ->assertRedirect(route('portal.login'))
            ->assertSessionHas('url.intended', url('/player/squads?claim=TXC-UCIP5FKV0Q'));

        $this->get('/organizer/dashboard')
            ->assertRedirect(route('portal.login', ['role' => 'organizer']));

        $this->get('/dashboard')
            ->assertRedirect(route('login'));
    }
}
