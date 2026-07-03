<?php

use App\Http\Controllers\GameController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SubscriptionFeatureController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

// Auth (guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login',     [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get('/register',  [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::get('/', fn() => view('welcome'))->name('home');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');

    // Users
    Route::get('/users/datatable', [UserController::class, 'datatable'])->name('users.datatable');
    Route::get('/users/roles', fn() => view('users.roles', [
        'users' => User::with('roles')->get(),
        'roles' => Role::all(),
    ]))->name('users.roles');
    Route::resource('users', UserController::class)->only(['index', 'create', 'store', 'destroy']);

    // Games
    Route::get('/games',           [GameController::class, 'webIndex'])->name('games.index');
    Route::get('/games/datatable', [GameController::class, 'datatable'])->name('games.datatable');
    Route::get('/games/create',    fn() => view('games.create'));
    Route::get('/games/{game}/edit', fn(string $game) => view('games.edit', [
        'game' => \App\Models\Game::findOrFail($game),
    ]));

    // Roles
    Route::get('/roles',           [RoleController::class, 'webIndex'])->name('roles.index');
    Route::get('/roles/datatable', [RoleController::class, 'datatable'])->name('roles.datatable');
    Route::resource('roles', RoleController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

    // Permissions
    Route::get('/permissions',           [PermissionController::class, 'webIndex'])->name('permissions.index');
    Route::get('/permissions/datatable', [PermissionController::class, 'datatable'])->name('permissions.datatable');
    Route::resource('permissions', PermissionController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

    // Subscription Plans
    Route::get('/subscription-plans',           [SubscriptionPlanController::class, 'webIndex'])->name('subscription-plans.index');
    Route::get('/subscription-plans/datatable', [SubscriptionPlanController::class, 'datatable'])->name('subscription-plans.datatable');
    Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);

    // Subscription Features
    Route::get('/subscription-features',           [SubscriptionFeatureController::class, 'webIndex'])->name('subscription-features.index');
    Route::get('/subscription-features/datatable', [SubscriptionFeatureController::class, 'datatable'])->name('subscription-features.datatable');
    Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['create', 'store', 'edit', 'update', 'destroy']);
});
