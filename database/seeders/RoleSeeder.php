<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

class RoleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (RoleEnum::cases() as $roleEnum) {
            Role::firstOrCreate(
                ['name' => $roleEnum->value, 'guard_name' => 'web']
            );
        }

        // Super Admin gets all permissions
        $superAdmin = Role::findByName(RoleEnum::SuperAdmin->value);
        $superAdmin->syncPermissions(PermissionEnum::values());
    }
}
