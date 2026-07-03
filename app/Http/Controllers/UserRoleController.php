<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UserRole\AssignRoleRequest;
use App\Http\Requests\UserRole\SyncRoleRequest;
use App\Http\Resources\PermissionResource;
use App\Http\Resources\RoleResource;
use App\Http\Resources\UserRoleResource;
use App\Models\User;
use App\Services\UserRoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserRoleController extends Controller
{
    public function __construct(
        private readonly UserRoleService $userRoleService,
    ) {}

    public function roles(User $user): AnonymousResourceCollection
    {
        return RoleResource::collection($this->userRoleService->getRoles($user));
    }

    public function permissions(User $user): AnonymousResourceCollection
    {
        return PermissionResource::collection($this->userRoleService->getPermissions($user));
    }

    public function assign(AssignRoleRequest $request, User $user): UserRoleResource
    {
        $user = $this->userRoleService->assignRole($user, $request->validated('role'));

        return new UserRoleResource($user->load('roles'));
    }

    public function remove(AssignRoleRequest $request, User $user): UserRoleResource
    {
        $user = $this->userRoleService->removeRole($user, $request->validated('role'));

        return new UserRoleResource($user->load('roles'));
    }

    public function sync(SyncRoleRequest $request, User $user): UserRoleResource
    {
        $user = $this->userRoleService->syncRoles($user, $request->validated('roles'));

        return new UserRoleResource($user->load('roles'));
    }

    public function checkPermission(User $user, string $permission): JsonResponse
    {
        return response()->json([
            'has_permission' => $this->userRoleService->hasPermission($user, $permission),
        ]);
    }

    public function checkRole(User $user, string $role): JsonResponse
    {
        return response()->json([
            'has_role' => $this->userRoleService->hasRole($user, $role),
        ]);
    }
}
