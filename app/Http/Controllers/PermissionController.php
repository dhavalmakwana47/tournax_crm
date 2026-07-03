<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\DTOs\PermissionDTO;
use App\Http\Requests\Permission\StorePermissionRequest;
use App\Http\Requests\Permission\UpdatePermissionRequest;
use App\Http\Resources\PermissionResource;
use App\Services\PermissionService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;

class PermissionController extends Controller
{
    public function __construct(
        private readonly PermissionService $permissionService,
    ) {}

    public function index(): AnonymousResourceCollection
    {
        return PermissionResource::collection($this->permissionService->list());
    }

    public function webIndex(): View
    {
        return view('permissions.index');
    }

    public function create(): View
    {
        return view('permissions.create', [
            'modules' => array_keys(\App\Enums\PermissionEnum::grouped()),
        ]);
    }

    public function edit(int $id): View
    {
        return view('permissions.edit', [
            'permission' => Permission::findOrFail($id),
            'modules'    => array_keys(\App\Enums\PermissionEnum::grouped()),
        ]);
    }

    public function datatable(): \Illuminate\Http\JsonResponse
    {
        $query = \Spatie\Permission\Models\Permission::query();

        return datatables()->eloquent($query)
            ->addColumn('module', fn($p) => explode('.', $p->name)[0])
            ->addColumn('actions', fn($p) => $p->id)
            ->toJson();
    }

    public function grouped(): JsonResponse
    {
        return response()->json($this->permissionService->listGrouped());
    }

    public function show(int $id): PermissionResource
    {
        return new PermissionResource($this->permissionService->find($id));
    }

    public function store(StorePermissionRequest $request): PermissionResource
    {
        $permission = $this->permissionService->create(PermissionDTO::fromRequest($request->validated()));

        return new PermissionResource($permission);
    }

    public function update(UpdatePermissionRequest $request, int $id): PermissionResource
    {
        $permission = $this->permissionService->update($id, PermissionDTO::fromRequest($request->validated()));

        return new PermissionResource($permission);
    }

    public function destroy(int $id): JsonResponse
    {
        $this->permissionService->delete($id);

        return response()->json(['message' => 'Permission deleted.']);
    }
}
