<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LogViewerAccessTest extends TestCase
{
    use DatabaseTransactions;

    public function test_guest_receives_not_found_for_log_viewer_and_api(): void
    {
        $this->get('/log-viewer')
            ->assertNotFound();

        $this->getJson('/log-viewer/api/folders')
            ->assertNotFound();
    }

    public function test_non_super_admin_roles_receive_not_found_for_log_viewer(): void
    {
        foreach ([RoleEnum::Player, RoleEnum::Organizer, RoleEnum::Admin] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get('/log-viewer')
                ->assertNotFound();

            $this->actingAs($user)
                ->getJson('/log-viewer/api/folders')
                ->assertNotFound();
        }
    }

    public function test_super_admin_can_access_log_viewer_and_api(): void
    {
        $superAdmin = $this->createUserWithRole(RoleEnum::SuperAdmin);

        $this->actingAs($superAdmin)
            ->get('/log-viewer')
            ->assertOk();

        $this->actingAs($superAdmin)
            ->getJson('/log-viewer/api/folders')
            ->assertOk();
    }

    private function createUserWithRole(RoleEnum $role): User
    {
        Role::findOrCreate($role->value, 'web');

        $unique = uniqid();
        $user = User::query()->create([
            'name'     => "Test {$role->value} {$unique}",
            'email'    => "lv-{$unique}@example.test",
            'password' => Hash::make('password123'),
        ]);
        $user->assignRole($role->value);

        return $user;
    }
}
