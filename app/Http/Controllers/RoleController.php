<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\RoleDTO;
use App\Http\Requests\Role\StoreRoleRequest;
use App\Http\Requests\Role\SyncPermissionsRequest;
use App\Http\Requests\Role\UpdateRoleRequest;
use App\Http\Resources\RoleResource;
use App\Services\RoleService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function __construct(
        private readonly RoleService $roleService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return RoleResource::collection($this->roleService->list());
    }

    public function webIndex(): View
    {
        return view('roles.index');
    }

    public function create(): View
    {
        return view('roles.create', [
            'permissions' => Permission::all()->groupBy(fn($p) => explode('.', $p->name)[0]),
        ]);
    }

    public function edit(int $id): View
    {
        $role = Role::with('permissions')->findOrFail($id);

        return view('roles.edit', [
            'role'        => $role,
            'permissions' => Permission::all()->groupBy(fn($p) => explode('.', $p->name)[0]),
        ]);
    }

    public function datatable(): \Illuminate\Http\JsonResponse
    {
        $query = \Spatie\Permission\Models\Role::withCount('permissions');

        return datatables()->eloquent($query)
            ->addColumn('actions', fn($r) => $r->id)
            ->toJson();
    }

    public function show(int $id): RoleResource
    {
        return new RoleResource($this->roleService->find($id));
    }

    public function store(StoreRoleRequest $request): RoleResource
    {
        $role = $this->roleService->create(RoleDTO::fromRequest($request->validated()));

        return new RoleResource($role);
    }

    public function update(UpdateRoleRequest $request, int $id): RoleResource
    {
        $role = $this->roleService->update($id, RoleDTO::fromRequest($request->validated()));

        return new RoleResource($role);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->roleService->delete($id);

        return response()->json(['message' => 'Role deleted.']);
    }

    public function syncPermissions(SyncPermissionsRequest $request, int $id): RoleResource
    {
        $role = $this->roleService->syncPermissions($id, $request->validated('permissions'));

        return new RoleResource($role);
    }

    public function assignPermissions(SyncPermissionsRequest $request, int $id): RoleResource
    {
        $role = $this->roleService->assignPermissions($id, $request->validated('permissions'));

        return new RoleResource($role);
    }

    public function removePermissions(SyncPermissionsRequest $request, int $id): RoleResource
    {
        $role = $this->roleService->removePermissions($id, $request->validated('permissions'));

        return new RoleResource($role);
    }
}
