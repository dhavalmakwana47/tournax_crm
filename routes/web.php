<?php

use App\Enums\PermissionEnum;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SubscriptionFeatureController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

use App\Http\Controllers\WidgetAdminController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\SupportController;

// Auth (guest only)
Route::middleware('guest')->group(function () {
    Route::get('/login',     [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login',    [AuthController::class, 'login']);
    Route::get('/register',  [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);

    // Portal Auth (front users)
    Route::get('/portal/login',      [PortalAuthController::class, 'loginForm'])->name('portal.login');
    Route::post('/portal/login',     [PortalAuthController::class, 'login']);
    Route::get('/portal/register',   [PortalAuthController::class, 'registerForm'])->name('portal.register');
    Route::post('/portal/register',  [PortalAuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');

Route::get('/', fn() => \Inertia\Inertia::render('Welcome'))->name('home');
Route::get('/privacy-policy', fn() => \Inertia\Inertia::render('PrivacyPolicy'))->name('privacy-policy');
Route::get('/faq', fn() => \Inertia\Inertia::render('FAQ'))->name('faq');
Route::get('/pricing', PricingController::class)->name('pricing');
Route::get('/download-beta', fn() => \Inertia\Inertia::render('DownloadBeta'))->name('download-beta');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

Route::middleware('auth')->group(function () {
    Route::get('/dashboard', fn() => view('dashboard'))->name('dashboard');

    // Portal Dashboards (role-restricted)
    Route::middleware('role:Organizer')->get('/organizer/dashboard', function () {
        return \Inertia\Inertia::render('Organizer/Dashboard');
    })->name('organizer.dashboard');

    Route::middleware('role:Player')->get('/player/dashboard', function () {
        return \Inertia\Inertia::render('Player/Dashboard');
    })->name('player.dashboard');

    // Users
    Route::middleware('permission:'.PermissionEnum::UsersView->value)->group(function () {
        Route::get('/users/datatable', [UserController::class, 'datatable'])->name('users.datatable');
        Route::get('/users/roles', fn() => view('users.roles', [
            'users' => User::with('roles')->get(),
            'roles' => Role::all(),
        ]))->name('users.roles');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });

    // Support Tickets
    Route::middleware('permission:'.PermissionEnum::SupportView->value)->group(function () {
        Route::get('/support', [SupportController::class, 'index'])->name('support.index');
        Route::get('/support/datatable', [SupportController::class, 'datatable'])->name('support.datatable');
    });
    Route::middleware('permission:'.PermissionEnum::SupportEdit->value)->group(function () {
        Route::put('/support/{id}/status', [SupportController::class, 'updateStatus'])->name('support.status');
        Route::delete('/support/{id}', [SupportController::class, 'destroy'])->name('support.destroy');
    });
    Route::middleware('permission:'.PermissionEnum::UsersCreate->value)
        ->group(fn() => Route::resource('users', UserController::class)->only(['create', 'store']));
    Route::middleware('permission:'.PermissionEnum::UsersDelete->value)
        ->group(fn() => Route::resource('users', UserController::class)->only(['destroy']));

    // Games
    Route::middleware('permission:'.PermissionEnum::TournamentsView->value)->group(function () {
        Route::get('/games',           [GameController::class, 'webIndex'])->name('games.index');
        Route::get('/games/datatable', [GameController::class, 'datatable'])->name('games.datatable');
    });
    Route::middleware('permission:'.PermissionEnum::TournamentsCreate->value)
        ->get('/games/create', fn() => view('games.create'));
    Route::middleware('permission:'.PermissionEnum::TournamentsEdit->value)
        ->get('/games/{game}/edit', fn(string $game) => view('games.edit', [
            'game' => \App\Models\Game::findOrFail($game),
        ]));

    // Roles
    Route::middleware('permission:'.PermissionEnum::RolesView->value)->group(function () {
        Route::get('/roles',           [RoleController::class, 'webIndex'])->name('roles.index');
        Route::get('/roles/datatable', [RoleController::class, 'datatable'])->name('roles.datatable');
    });
    Route::middleware('permission:'.PermissionEnum::RolesCreate->value)
        ->group(fn() => Route::resource('roles', RoleController::class)->only(['create', 'store']));
    Route::middleware('permission:'.PermissionEnum::RolesEdit->value)->group(function () {
        Route::resource('roles', RoleController::class)->only(['edit', 'update']);
        Route::post('/roles/{id}/permissions/sync', [RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');
    });
    Route::middleware('permission:'.PermissionEnum::RolesDelete->value)
        ->group(fn() => Route::resource('roles', RoleController::class)->only(['destroy']));

    // Permissions
    Route::middleware('permission:'.PermissionEnum::PermissionsView->value)->group(function () {
        Route::get('/permissions',           [PermissionController::class, 'webIndex'])->name('permissions.index');
        Route::get('/permissions/datatable', [PermissionController::class, 'datatable'])->name('permissions.datatable');
    });
    Route::middleware('permission:'.PermissionEnum::PermissionsCreate->value)
        ->group(fn() => Route::resource('permissions', PermissionController::class)->only(['create', 'store']));
    Route::middleware('permission:'.PermissionEnum::PermissionsEdit->value)
        ->group(fn() => Route::resource('permissions', PermissionController::class)->only(['edit', 'update']));
    Route::middleware('permission:'.PermissionEnum::PermissionsDelete->value)
        ->group(fn() => Route::resource('permissions', PermissionController::class)->only(['destroy']));

    // Subscription Plans
    Route::middleware('permission:'.PermissionEnum::SubscriptionsView->value)->group(function () {
        Route::get('/subscription-plans',           [SubscriptionPlanController::class, 'webIndex'])->name('subscription-plans.index');
        Route::get('/subscription-plans/datatable', [SubscriptionPlanController::class, 'datatable'])->name('subscription-plans.datatable');
    });
    Route::middleware('permission:'.PermissionEnum::SubscriptionsCreate->value)
        ->group(fn() => Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['create', 'store']));
    Route::middleware('permission:'.PermissionEnum::SubscriptionsEdit->value)
        ->group(fn() => Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['edit', 'update']));
    Route::middleware('permission:'.PermissionEnum::SubscriptionsDelete->value)
        ->group(fn() => Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['destroy']));

    // Subscription Features
    Route::middleware('permission:'.PermissionEnum::SubscriptionsView->value)->group(function () {
        Route::get('/subscription-features',           [SubscriptionFeatureController::class, 'webIndex'])->name('subscription-features.index');
        Route::get('/subscription-features/datatable', [SubscriptionFeatureController::class, 'datatable'])->name('subscription-features.datatable');
    });
    Route::middleware('permission:'.PermissionEnum::SubscriptionsCreate->value)
        ->group(fn() => Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['create', 'store']));
    Route::middleware('permission:'.PermissionEnum::SubscriptionsEdit->value)
        ->group(fn() => Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['edit', 'update']));
    Route::middleware('permission:'.PermissionEnum::SubscriptionsDelete->value)
        ->group(fn() => Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['destroy']));

    // Widget CMS (Design Management System)
    Route::middleware('permission:'.PermissionEnum::WidgetsView->value)->group(function () {
        Route::get('/admin/widgets', [WidgetAdminController::class, 'index'])->name('admin.widgets.index');
        Route::get('/admin/widgets/datatable', [WidgetAdminController::class, 'datatable'])->name('admin.widgets.datatable');
        Route::get('/admin/widgets/{id}', [WidgetAdminController::class, 'show'])->name('admin.widgets.show')->where('id', '[0-9]+');
    });
    Route::middleware('permission:'.PermissionEnum::WidgetsCreate->value)->group(function () {
        Route::get('/admin/widgets/create', [WidgetAdminController::class, 'create'])->name('admin.widgets.create');
        Route::post('/admin/widgets', [WidgetAdminController::class, 'store'])->name('admin.widgets.store');
        Route::post('/admin/widgets/{id}/duplicate', [WidgetAdminController::class, 'duplicate'])->name('admin.widgets.duplicate');
    });
    Route::middleware('permission:'.PermissionEnum::WidgetsEdit->value)->group(function () {
        Route::get('/admin/widgets/{id}/edit', [WidgetAdminController::class, 'edit'])->name('admin.widgets.edit');
        Route::put('/admin/widgets/{id}', [WidgetAdminController::class, 'update'])->name('admin.widgets.update');
        Route::post('/admin/widgets/{id}/publish', [WidgetAdminController::class, 'publish'])->name('admin.widgets.publish');
        Route::delete('/admin/widgets/assets/{assetId}', [WidgetAdminController::class, 'deleteAsset'])->name('admin.widgets.assets.delete');
    });
    Route::middleware('permission:'.PermissionEnum::WidgetsDelete->value)->group(function () {
        Route::delete('/admin/widgets/{id}', [WidgetAdminController::class, 'destroy'])->name('admin.widgets.destroy');
        Route::post('/admin/widgets/bulk-action', [WidgetAdminController::class, 'bulkAction'])->name('admin.widgets.bulk-action');
    });
});
