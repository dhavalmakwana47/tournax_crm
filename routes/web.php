<?php

use App\Http\Controllers\RazorpayWebhookController;
use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use App\Http\Controllers\AdminAiUsageController;
use App\Http\Controllers\AdminAppErrorLogController;
use App\Http\Controllers\AdminBlogController;
use App\Http\Controllers\AdminCommandController;
use App\Http\Controllers\AdminDashboardController;
use App\Http\Controllers\AdminPushNotificationSettingsController;
use App\Http\Controllers\AdminScrimController;
use App\Http\Controllers\AdminSubscriptionController;
use App\Http\Controllers\AdminTournamentController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\PermissionController;
use App\Http\Controllers\PortalProfileController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\SubscriptionFeatureController;
use App\Http\Controllers\SubscriptionPlanController;
use App\Http\Controllers\SupportController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\UserController;
use App\Models\User;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Models\Role;

require __DIR__ . '/front.php';

// Razorpay webhook — no CSRF, no auth
Route::post('/webhooks/razorpay', RazorpayWebhookController::class . '@handle')
    ->withoutMiddleware([\Illuminate\Foundation\Http\Middleware\VerifyCsrfToken::class])
    ->name('webhooks.razorpay');

// Admin auth
Route::middleware('guest')->group(function () {
    Route::get('/login',    [AuthController::class, 'loginForm'])->name('login');
    Route::post('/login',   [AuthController::class, 'login'])->middleware('throttle:login');
    Route::get('/register', [AuthController::class, 'registerForm'])->name('register');
    Route::post('/register', [AuthController::class, 'register']);
});

Route::post('/logout', [AuthController::class, 'logout'])->name('logout')->middleware('auth');


// Admin-only routes (blocks Player & Organizer)
Route::middleware(['auth', 'admin'])->group(function () {
    Route::get('/dashboard', AdminDashboardController::class)->name('dashboard');
    Route::get('/profile', [PortalProfileController::class, 'editAdmin'])->name('admin.profile.edit');
    Route::put('/profile', [PortalProfileController::class, 'update'])->name('admin.profile.update');
    Route::put('/profile/password', [PortalProfileController::class, 'updatePassword'])->name('admin.profile.password');

    // Users
    Route::middleware('permission:' . PermissionEnum::UsersView->value)->group(function () {
        Route::get('/users/datatable', [UserController::class, 'datatable'])->name('users.datatable');
        Route::get('/users/roles', fn() => view('users.roles', [
            'users' => User::with('roles')->get(),
            'roles' => Role::all(),
        ]))->name('users.roles');
        Route::get('/users', [UserController::class, 'index'])->name('users.index');
    });
    Route::middleware('permission:' . PermissionEnum::UsersCreate->value)
        ->group(fn() => Route::resource('users', UserController::class)->only(['create', 'store']));
    Route::middleware('permission:' . PermissionEnum::UsersDelete->value)
        ->group(fn() => Route::resource('users', UserController::class)->only(['destroy']));

    // Support Tickets
    Route::middleware('permission:' . PermissionEnum::SupportView->value)->group(function () {
        Route::get('/support', [SupportController::class, 'index'])->name('support.index');
        Route::get('/support/datatable', [SupportController::class, 'datatable'])->name('support.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::SupportEdit->value)->group(function () {
        Route::put('/support/{id}/status', [SupportController::class, 'updateStatus'])->name('support.status');
        Route::delete('/support/{id}', [SupportController::class, 'destroy'])->name('support.destroy');
    });

    // Admin Tournaments
    Route::middleware('permission:' . PermissionEnum::TournamentsView->value)->group(function () {
        Route::get('/admin/tournaments', [AdminTournamentController::class, 'index'])->name('admin.tournaments.index');
        Route::get('/admin/tournaments/datatable', [AdminTournamentController::class, 'datatable'])->name('admin.tournaments.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::TournamentsEdit->value)
        ->patch('/admin/tournaments/{tournament}/status', [AdminTournamentController::class, 'updateStatus'])
        ->whereNumber('tournament')
        ->name('admin.tournaments.status');
    Route::middleware('permission:' . PermissionEnum::TournamentsDelete->value)
        ->delete('/admin/tournaments/{tournament}', [AdminTournamentController::class, 'destroy'])
        ->whereNumber('tournament')
        ->name('admin.tournaments.destroy');

    // Admin Scrims
    Route::middleware('permission:' . PermissionEnum::TournamentsView->value)->group(function () {
        Route::get('/admin/scrims', [AdminScrimController::class, 'index'])->name('admin.scrims.index');
        Route::get('/admin/scrims/datatable', [AdminScrimController::class, 'datatable'])->name('admin.scrims.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::TournamentsEdit->value)
        ->patch('/admin/scrims/{scrim}/status', [AdminScrimController::class, 'updateStatus'])
        ->whereNumber('scrim')
        ->name('admin.scrims.status');
    Route::middleware('permission:' . PermissionEnum::TournamentsDelete->value)
        ->delete('/admin/scrims/{scrim}', [AdminScrimController::class, 'destroy'])
        ->whereNumber('scrim')
        ->name('admin.scrims.destroy');

    // Games
    Route::middleware('permission:' . PermissionEnum::TournamentsView->value)->group(function () {
        Route::get('/games',           [GameController::class, 'webIndex'])->name('games.index');
        Route::get('/games/datatable', [GameController::class, 'datatable'])->name('games.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::TournamentsCreate->value)
        ->get('/games/create', fn() => view('games.create'));
    Route::middleware('permission:' . PermissionEnum::TournamentsEdit->value)
        ->get('/games/{game}/edit', fn(string $game) => view('games.edit', [
            'game' => \App\Models\Game::findOrFail($game),
        ]));

    // Roles
    Route::middleware('permission:' . PermissionEnum::RolesView->value)->group(function () {
        Route::get('/roles',           [RoleController::class, 'webIndex'])->name('roles.index');
        Route::get('/roles/datatable', [RoleController::class, 'datatable'])->name('roles.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::RolesCreate->value)
        ->group(fn() => Route::resource('roles', RoleController::class)->only(['create', 'store']));
    Route::middleware('permission:' . PermissionEnum::RolesEdit->value)->group(function () {
        Route::resource('roles', RoleController::class)->only(['edit', 'update']);
        Route::post('/roles/{id}/permissions/sync', [RoleController::class, 'syncPermissions'])->name('roles.permissions.sync');
    });
    Route::middleware('permission:' . PermissionEnum::RolesDelete->value)
        ->group(fn() => Route::resource('roles', RoleController::class)->only(['destroy']));

    // Permissions
    Route::middleware('permission:' . PermissionEnum::PermissionsView->value)->group(function () {
        Route::get('/permissions',           [PermissionController::class, 'webIndex'])->name('permissions.index');
        Route::get('/permissions/datatable', [PermissionController::class, 'datatable'])->name('permissions.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::PermissionsCreate->value)
        ->group(fn() => Route::resource('permissions', PermissionController::class)->only(['create', 'store']));
    Route::middleware('permission:' . PermissionEnum::PermissionsEdit->value)
        ->group(fn() => Route::resource('permissions', PermissionController::class)->only(['edit', 'update']));
    Route::middleware('permission:' . PermissionEnum::PermissionsDelete->value)
        ->group(fn() => Route::resource('permissions', PermissionController::class)->only(['destroy']));

    // Templates
    Route::middleware('permission:' . PermissionEnum::TemplatesView->value)->group(function () {
        Route::get('/templates/datatable', [TemplateController::class, 'datatable'])->name('templates.datatable');
        Route::get('/templates/export', [TemplateController::class, 'export'])->name('templates.export');
        Route::get('/templates/{template}/export', [TemplateController::class, 'exportOne'])
            ->whereNumber('template')
            ->name('templates.export-one');
        Route::resource('templates', TemplateController::class)->only(['index', 'show']);
    });
    Route::middleware('permission:' . PermissionEnum::TemplatesCreate->value)->group(function () {
        Route::post('/templates/import', [TemplateController::class, 'import'])->name('templates.import');
        Route::resource('templates', TemplateController::class)->only(['create', 'store']);
    });
    Route::middleware('permission:' . PermissionEnum::TemplatesEdit->value)
        ->group(fn() => Route::resource('templates', TemplateController::class)->only(['edit', 'update']));
    Route::middleware('permission:' . PermissionEnum::TemplatesDelete->value)
        ->group(fn() => Route::resource('templates', TemplateController::class)->only(['destroy']));

    // Subscription Plans
    Route::middleware('permission:' . PermissionEnum::SubscriptionsView->value)->group(function () {
        Route::get('/subscription-plans',           [SubscriptionPlanController::class, 'webIndex'])->name('subscription-plans.index');
        Route::get('/subscription-plans/datatable', [SubscriptionPlanController::class, 'datatable'])->name('subscription-plans.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::SubscriptionsCreate->value)
        ->group(fn() => Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['create', 'store']));
    Route::middleware('permission:' . PermissionEnum::SubscriptionsEdit->value)
        ->group(fn() => Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['edit', 'update']));
    Route::middleware('permission:' . PermissionEnum::SubscriptionsDelete->value)
        ->group(fn() => Route::resource('subscription-plans', SubscriptionPlanController::class)->only(['destroy']));

    // Subscription Features
    Route::middleware('permission:' . PermissionEnum::SubscriptionsView->value)->group(function () {
        Route::get('/subscription-features',           [SubscriptionFeatureController::class, 'webIndex'])->name('subscription-features.index');
        Route::get('/subscription-features/datatable', [SubscriptionFeatureController::class, 'datatable'])->name('subscription-features.datatable');
    });
    Route::middleware('permission:' . PermissionEnum::SubscriptionsCreate->value)
        ->group(fn() => Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['create', 'store']));
    Route::middleware('permission:' . PermissionEnum::SubscriptionsEdit->value)
        ->group(fn() => Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['edit', 'update']));
    Route::middleware('permission:' . PermissionEnum::SubscriptionsDelete->value)
        ->group(fn() => Route::resource('subscription-features', SubscriptionFeatureController::class)->only(['destroy']));

    // Purchased User Subscriptions
    Route::middleware('permission:' . PermissionEnum::SubscriptionsView->value)->group(function () {
        Route::get('/admin/subscriptions', [AdminSubscriptionController::class, 'index'])->name('admin.subscriptions.index');
        Route::get('/admin/subscriptions/datatable', [AdminSubscriptionController::class, 'datatable'])->name('admin.subscriptions.datatable');
        Route::get('/admin/subscriptions/users/search', [AdminSubscriptionController::class, 'usersSearch'])->name('admin.subscriptions.users-search');
    });
    Route::middleware('permission:' . PermissionEnum::SubscriptionsEdit->value . '|' . PermissionEnum::SubscriptionsCreate->value)
        ->post('/admin/subscriptions', [AdminSubscriptionController::class, 'store'])
        ->name('admin.subscriptions.store');
    Route::middleware('permission:' . PermissionEnum::SubscriptionsEdit->value)
        ->patch('/admin/subscriptions/{subscription}/status', [AdminSubscriptionController::class, 'updateStatus'])
        ->whereNumber('subscription')
        ->name('admin.subscriptions.status');

    // Editorial Blog & News Management (Admin & Super Admin)
    Route::middleware('role:' . RoleEnum::SuperAdmin->value . '|' . RoleEnum::Admin->value)->group(function () {
        Route::get('/admin/blog', [AdminBlogController::class, 'index'])->name('admin.blog.index');
        Route::get('/admin/blog/datatable', [AdminBlogController::class, 'datatable'])->name('admin.blog.datatable');
        Route::get('/admin/blog/create', [AdminBlogController::class, 'create'])->name('admin.blog.create');
        Route::post('/admin/blog', [AdminBlogController::class, 'store'])->name('admin.blog.store');
        Route::get('/admin/blog/categories', [AdminBlogController::class, 'categories'])->name('admin.blog.categories');
        Route::post('/admin/blog/categories', [AdminBlogController::class, 'storeCategory'])->name('admin.blog.categories.store');
        Route::put('/admin/blog/categories/{category}', [AdminBlogController::class, 'updateCategory'])->name('admin.blog.categories.update');
        Route::delete('/admin/blog/categories/{category}', [AdminBlogController::class, 'destroyCategory'])->name('admin.blog.categories.destroy');
        Route::get('/admin/blog/{blog}/edit', [AdminBlogController::class, 'edit'])->name('admin.blog.edit');
        Route::put('/admin/blog/{blog}', [AdminBlogController::class, 'update'])->name('admin.blog.update');
        Route::delete('/admin/blog/{blog}', [AdminBlogController::class, 'destroy'])->name('admin.blog.destroy');

        Route::get('/commands', [AdminCommandController::class, 'index'])->name('commands.index');
        Route::post('/commands/run', [AdminCommandController::class, 'execute'])->name('commands.execute');

        Route::get('/admin/settings/notifications', [AdminPushNotificationSettingsController::class, 'edit'])
            ->name('admin.settings.notifications');
        Route::put('/admin/settings/notifications', [AdminPushNotificationSettingsController::class, 'update'])
            ->name('admin.settings.notifications.update');

        Route::get('/admin/ai-usage', [AdminAiUsageController::class, 'index'])
            ->name('admin.ai-usage.index');
        Route::get('/admin/ai-usage/datatable', [AdminAiUsageController::class, 'datatable'])
            ->name('admin.ai-usage.datatable');
        Route::put('/admin/ai-usage/settings', [AdminAiUsageController::class, 'updateSettings'])
            ->name('admin.ai-usage.settings');

        Route::get('/admin/app-logs', [AdminAppErrorLogController::class, 'index'])
            ->name('admin.app-logs.index');
        Route::get('/admin/app-logs/datatable', [AdminAppErrorLogController::class, 'datatable'])
            ->name('admin.app-logs.datatable');
        Route::get('/admin/app-logs/{appErrorLog}', [AdminAppErrorLogController::class, 'show'])
            ->whereNumber('appErrorLog')
            ->name('admin.app-logs.show');
        Route::delete('/admin/app-logs/{appErrorLog}', [AdminAppErrorLogController::class, 'destroy'])
            ->whereNumber('appErrorLog')
            ->name('admin.app-logs.destroy');
        Route::post('/admin/app-logs/bulk-delete', [AdminAppErrorLogController::class, 'bulkDestroy'])
            ->name('admin.app-logs.bulk-delete');
        Route::delete('/admin/app-logs', [AdminAppErrorLogController::class, 'clear'])
            ->name('admin.app-logs.clear');
    });
});
