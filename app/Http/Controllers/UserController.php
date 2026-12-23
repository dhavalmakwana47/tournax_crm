<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Enums\RoleEnum;
use App\Http\Requests\User\StoreUserRequest;
use App\Models\User;
use App\Repositories\Contracts\OrganizationRepositoryInterface;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function __construct(
        private readonly OrganizationRepositoryInterface $organizationRepository,
    ) {}

    public function index(): View
    {
        return view('users.index', [
            'roles' => Role::orderBy('name')->get(),
        ]);
    }

    public function datatable(Request $request): JsonResponse
    {
        $query = User::with('roles')->select('users.*');

        if ($request->filled('role')) {
            $query->whereHas('roles', fn($q) => $q->where('name', $request->role));
        }

        if ($request->filled('verified')) {
            $query->when(
                $request->verified === '1',
                fn($q) => $q->whereNotNull('email_verified_at'),
                fn($q) => $q->whereNull('email_verified_at')
            );
        }

        return datatables()->eloquent($query)
            ->addColumn('roles', fn(User $u) => $u->roles->pluck('name')->implode(', '))
            ->addColumn('google', fn(User $u) => $u->hasGoogleLinked() ? 'Yes' : 'No')
            ->editColumn('last_activity_date', fn(User $u) => $u->last_activity_date?->toDateTimeString())
            ->orderColumn('last_activity_date', 'users.last_activity_date $1')
            ->editColumn('web_last_activity_date', fn(User $u) => $u->web_last_activity_date?->toDateTimeString())
            ->orderColumn('web_last_activity_date', 'users.web_last_activity_date $1')
            ->addColumn('can_delete', fn(User $u) => ! $u->hasAnyRole(RoleEnum::protected()))
            ->addColumn('actions', fn(User $u) => $u->id)
            ->toJson();
    }

    public function create(): View
    {
        return view('users.create', [
            'roles' => Role::all(),
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            $user = User::create([
                'name'     => $request->name,
                'email'    => $request->email,
                'password' => Hash::make($request->password),
            ]);

            if ($request->filled('role')) {
                $user->assignRole($request->role);

                if ($request->role === RoleEnum::Organizer->value) {
                    $this->organizationRepository->createDefaultForOrganizer($user);
                }
            }

            Log::info('User created', ['user' => $user->id, 'email' => $user->email]);
        });

        return redirect('/users')->with('success', 'User created successfully.');
    }

    public function destroy(Request $request, User $user): JsonResponse|RedirectResponse
    {
        if ($user->hasAnyRole(RoleEnum::protected())) {
            $message = 'Super Admin users cannot be deleted.';

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 403);
            }

            return redirect('/users')->with('error', $message);
        }

        DB::transaction(function () use ($user): void {
            Log::info('User deleted', ['user' => $user->id]);
            $user->delete();
        });

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'User deleted.',
            ]);
        }

        return redirect('/users')->with('success', 'User deleted.');
    }
}
