<?php

use App\Http\Controllers\ContactController;
use App\Http\Controllers\OrganizerDashboardController;
use App\Http\Controllers\OrganizerGroupController;
use App\Http\Controllers\OrganizerMatchController;
use App\Http\Controllers\OrganizerRoundController;
use App\Http\Controllers\OrganizerStageController;
use App\Http\Controllers\OrganizerTeamController;
use App\Http\Controllers\OrganizerTournamentController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PricingController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

// Guest-only
Route::middleware('guest')->group(function () {
    Route::get('/portal/login', [PortalAuthController::class, 'loginForm'])->name('portal.login');
    Route::post('/portal/login', [PortalAuthController::class, 'login']);
    Route::get('/portal/register', [PortalAuthController::class, 'registerForm'])->name('portal.register');
    Route::post('/portal/register', [PortalAuthController::class, 'register']);
});

// Public pages
Route::get('/', fn () => Inertia::render('Welcome'))->name('home');
Route::get('/privacy-policy', fn () => Inertia::render('PrivacyPolicy'))->name('privacy-policy');
Route::get('/faq', fn () => Inertia::render('FAQ'))->name('faq');
Route::get('/pricing', PricingController::class)->name('pricing');
Route::get('/download-beta', fn () => Inertia::render('DownloadBeta'))->name('download-beta');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Authenticated portal dashboards
Route::middleware('auth')->group(function () {
    Route::middleware('role:Organizer')->group(function () {
        Route::get('/organizer/dashboard', OrganizerDashboardController::class)->name('organizer.dashboard');
        Route::get('/organizer/tournaments', [OrganizerTournamentController::class, 'index'])->name('organizer.tournaments.index');
        Route::get('/organizer/tournaments/create', [OrganizerTournamentController::class, 'create'])->name('organizer.tournaments.create');
        Route::post('/organizer/tournaments', [OrganizerTournamentController::class, 'store'])->name('organizer.tournaments.store');
        Route::get('/organizer/tournaments/{tournament}', [OrganizerTournamentController::class, 'show'])->name('organizer.tournaments.show');
        Route::get('/organizer/tournaments/{tournament}/edit', [OrganizerTournamentController::class, 'edit'])->name('organizer.tournaments.edit');
        Route::put('/organizer/tournaments/{tournament}', [OrganizerTournamentController::class, 'update'])->name('organizer.tournaments.update');

        // Stage management
        Route::post('/organizer/stages', [OrganizerStageController::class, 'store'])->name('organizer.stages.store');
        Route::put('/organizer/stages', [OrganizerStageController::class, 'update'])->name('organizer.stages.update');
        Route::delete('/organizer/stages', [OrganizerStageController::class, 'destroy'])->name('organizer.stages.destroy');

        // Round management
        Route::post('/organizer/rounds', [OrganizerRoundController::class, 'store'])->name('organizer.rounds.store');
        Route::put('/organizer/rounds', [OrganizerRoundController::class, 'update'])->name('organizer.rounds.update');
        Route::delete('/organizer/rounds', [OrganizerRoundController::class, 'destroy'])->name('organizer.rounds.destroy');

        // Group management
        Route::post('/organizer/groups', [OrganizerGroupController::class, 'store'])->name('organizer.groups.store');
        Route::post('/organizer/groups/generate', [OrganizerGroupController::class, 'generate'])->name('organizer.groups.generate');
        Route::put('/organizer/groups', [OrganizerGroupController::class, 'update'])->name('organizer.groups.update');
        Route::delete('/organizer/groups', [OrganizerGroupController::class, 'destroy'])->name('organizer.groups.destroy');

        // Match management
        Route::post('/organizer/matches', [OrganizerMatchController::class, 'store'])->name('organizer.matches.store');
        Route::put('/organizer/matches', [OrganizerMatchController::class, 'update'])->name('organizer.matches.update');
        Route::delete('/organizer/matches', [OrganizerMatchController::class, 'destroy'])->name('organizer.matches.destroy');

        // Team & Player Roster management
        Route::post('/organizer/teams', [OrganizerTeamController::class, 'storeTeam'])->name('organizer.teams.store');
        Route::put('/organizer/teams', [OrganizerTeamController::class, 'updateTeam'])->name('organizer.teams.update');
        Route::delete('/organizer/teams', [OrganizerTeamController::class, 'destroyTeam'])->name('organizer.teams.destroy');

        Route::post('/organizer/players', [OrganizerTeamController::class, 'storePlayer'])->name('organizer.players.store');
        Route::put('/organizer/players', [OrganizerTeamController::class, 'updatePlayer'])->name('organizer.players.update');
        Route::delete('/organizer/players', [OrganizerTeamController::class, 'destroyPlayer'])->name('organizer.players.destroy');

        Route::post('/organizer/groups/assign-team', [OrganizerTeamController::class, 'assignToGroup'])->name('organizer.groups.assign-team');
        Route::post('/organizer/groups/remove-team', [OrganizerTeamController::class, 'removeFromGroup'])->name('organizer.groups.remove-team');
    });

    Route::middleware('role:Player')->get('/player/dashboard', function () {
        return Inertia::render('Player/Dashboard');
    })->name('player.dashboard');
});
