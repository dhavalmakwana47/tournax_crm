<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use App\Enums\RoleEnum;
use App\Enums\PermissionEnum;

return new class extends Migration
{
    public function up(): void
    {
        // Add permissions to DB
        $viewPermission = Permission::firstOrCreate(['name' => PermissionEnum::SupportView->value, 'guard_name' => 'web']);
        $editPermission = Permission::firstOrCreate(['name' => PermissionEnum::SupportEdit->value, 'guard_name' => 'web']);

        // Link them to Super Admin role
        $superAdmin = Role::where('name', RoleEnum::SuperAdmin->value)->first();
        if ($superAdmin) {
            $superAdmin->givePermissionTo([$viewPermission, $editPermission]);
        }
    }

    public function down(): void
    {
        Permission::whereIn('name', [
            PermissionEnum::SupportView->value,
            PermissionEnum::SupportEdit->value,
        ])->delete();
    }
};
