<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\PermissionEnum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    private User $adminUser;

    protected function setUp(): void
    {
        parent::setUp();

        $role = Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']);
        $permission = Permission::firstOrCreate(['name' => PermissionEnum::UsersView->value, 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $this->adminUser = User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@example.com',
        ]);
        $this->adminUser->assignRole($role);
    }

    public function test_user_datatable_can_sort_by_last_activity_date_desc(): void
    {
        $user1 = User::factory()->create([
            'name' => 'User One',
            'last_activity_date' => now()->subDays(2),
        ]);

        $user2 = User::factory()->create([
            'name' => 'User Two',
            'last_activity_date' => now()->subMinutes(10),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('users.datatable', [
                'draw' => 1,
                'columns' => [
                    0 => ['data' => 'id', 'name' => 'id', 'searchable' => 'true', 'orderable' => 'true'],
                    1 => ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
                    2 => ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true'],
                    3 => ['data' => 'roles', 'name' => 'roles', 'searchable' => 'false', 'orderable' => 'false'],
                    4 => ['data' => 'last_activity_date', 'name' => 'last_activity_date', 'searchable' => 'false', 'orderable' => 'true'],
                ],
                'order' => [
                    0 => ['column' => 4, 'dir' => 'desc'],
                ],
                'start' => 0,
                'length' => 10,
            ]));

        $response->assertOk();
        $data = $response->json('data');

        $this->assertNotEmpty($data);
        $firstResultId = $data[0]['id'];
        $this->assertEquals($user2->id, $firstResultId);
    }

    public function test_user_datatable_can_sort_by_last_activity_date_asc(): void
    {
        $user1 = User::factory()->create([
            'name' => 'User Old Activity',
            'last_activity_date' => now()->subDays(5),
        ]);

        $user2 = User::factory()->create([
            'name' => 'User Recent Activity',
            'last_activity_date' => now()->subMinutes(5),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('users.datatable', [
                'draw' => 1,
                'columns' => [
                    0 => ['data' => 'id', 'name' => 'id', 'searchable' => 'true', 'orderable' => 'true'],
                    1 => ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
                    2 => ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true'],
                    3 => ['data' => 'roles', 'name' => 'roles', 'searchable' => 'false', 'orderable' => 'false'],
                    4 => ['data' => 'last_activity_date', 'name' => 'last_activity_date', 'searchable' => 'false', 'orderable' => 'true'],
                ],
                'order' => [
                    0 => ['column' => 4, 'dir' => 'asc'],
                ],
                'start' => 0,
                'length' => 10,
            ]));

        $response->assertOk();
        $data = $response->json('data');

        $this->assertNotEmpty($data);
        $firstResultId = $data[0]['id'];
        $this->assertEquals($user1->id, $firstResultId);
    }

    public function test_user_datatable_can_sort_by_web_last_activity_date_desc(): void
    {
        $user1 = User::factory()->create([
            'name' => 'Older Web User',
            'web_last_activity_date' => now()->subDays(3),
        ]);

        $user2 = User::factory()->create([
            'name' => 'Recent Web User',
            'web_last_activity_date' => now()->subMinutes(2),
        ]);

        $response = $this->actingAs($this->adminUser)
            ->getJson(route('users.datatable', [
                'draw' => 1,
                'columns' => [
                    0 => ['data' => 'id', 'name' => 'id', 'searchable' => 'true', 'orderable' => 'true'],
                    1 => ['data' => 'name', 'name' => 'name', 'searchable' => 'true', 'orderable' => 'true'],
                    2 => ['data' => 'email', 'name' => 'email', 'searchable' => 'true', 'orderable' => 'true'],
                    3 => ['data' => 'roles', 'name' => 'roles', 'searchable' => 'false', 'orderable' => 'false'],
                    4 => ['data' => 'last_activity_date', 'name' => 'last_activity_date', 'searchable' => 'false', 'orderable' => 'true'],
                    5 => ['data' => 'web_last_activity_date', 'name' => 'web_last_activity_date', 'searchable' => 'false', 'orderable' => 'true'],
                ],
                'order' => [
                    0 => ['column' => 5, 'dir' => 'desc'],
                ],
                'start' => 0,
                'length' => 10,
            ]));

        $response->assertOk();
        $data = $response->json('data');

        $this->assertNotEmpty($data);
        $this->assertEquals($user2->id, $data[0]['id']);
    }
}
