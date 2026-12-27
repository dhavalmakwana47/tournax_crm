<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Player\PlayerTournamentController;
use App\Http\Controllers\Api\Player\PlayerParticipationRequestController;
use App\Http\Controllers\Api\Player\PlayerSquadController;
use App\Http\Controllers\Api\Player\PlayerMatchesController;
use App\Http\Controllers\Api\Player\PlayerStatsController;
use App\Http\Controllers\Api\Player\PlayerDashboardController;
use App\Http\Controllers\Api\Player\PlayerCalendarController;
use App\Http\Controllers\Api\Player\PlayerScrimController;
use App\Http\Controllers\Api\Player\PublicPlayerProfileController;
use App\Http\Controllers\Api\PlayerSearchController;
use App\Http\Controllers\Api\ProfileController;

Route::middleware(['auth:sanctum', 'update_activity', 'role:Player'])->group(function (): void {
    Route::prefix('player')->group(function (): void {
        // Dashboard
        Route::post('dashboard', PlayerDashboardController::class);

        // Player search (squad preset add-player) & public player profile
        Route::post('players/search', PlayerSearchController::class);
        Route::post('players/profile', [PublicPlayerProfileController::class, 'show']);

        // Tournaments
        Route::post('tournaments', [PlayerTournamentController::class, 'index']);
        Route::post('tournaments/show', [PlayerTournamentController::class, 'show']);
        Route::post('tournaments/detail', [PlayerTournamentController::class, 'fullDetail']);
        Route::post('tournaments/polls/vote', [PlayerTournamentController::class, 'votePoll']);
        Route::post('tournaments/join', [PlayerTournamentController::class, 'join']);
        Route::post('tournaments/leave', [PlayerTournamentController::class, 'leave']);
        Route::post('tournaments/participated', [PlayerTournamentController::class, 'participated']);

        // Logged-in password change (alias of /api/v1/profile/password)
        Route::post('profile/password', [ProfileController::class, 'updatePassword']);

        // Tournament participation requests (apply / track)
        Route::post('participation-requests', [PlayerParticipationRequestController::class, 'index']);
        Route::post('participation-requests/form', [PlayerParticipationRequestController::class, 'form']);
        Route::post('participation-requests/submit', [PlayerParticipationRequestController::class, 'store']);
        Route::post('participation-requests/cancel', [PlayerParticipationRequestController::class, 'cancel']);
        Route::post('participation-requests/lookup', [PlayerParticipationRequestController::class, 'lookup']);

        // Squads / My Tournament Teams / presets / claim
        Route::post('squads', [PlayerSquadController::class, 'index']);
        Route::post('teams', [PlayerSquadController::class, 'teams']);
        Route::post('tournament-teams', [PlayerSquadController::class, 'teams']);
        Route::post('squads/presets', [PlayerSquadController::class, 'storePreset']);
        Route::post('squads/presets/update', [PlayerSquadController::class, 'updatePreset']);
        Route::post('squads/presets/delete', [PlayerSquadController::class, 'destroyPreset']);
        Route::post('squads/claim', [PlayerSquadController::class, 'claimSlot']);
        Route::post('squads/claim-token', [PlayerSquadController::class, 'generateClaimToken']);

        // Match Center / calendar / proofs / check-in
        Route::post('matches', [PlayerMatchesController::class, 'index']);
        Route::post('matches/show', [PlayerMatchesController::class, 'show']);
        Route::post('matches/submissions', [PlayerMatchesController::class, 'submitProof']);
        Route::post('calendar', PlayerCalendarController::class);
        Route::post('tournaments/check-in', [PlayerMatchesController::class, 'checkIn']);

        // Stats & Game UIDs
        Route::post('stats', [PlayerStatsController::class, 'index']);
        Route::post('game-profiles', [PlayerStatsController::class, 'upsertGameProfile']);
        Route::post('game-profiles/delete', [PlayerStatsController::class, 'destroyGameProfile']);

        // Scrims
        Route::post('scrims', [PlayerScrimController::class, 'series']);
        Route::post('scrims/series/show', [PlayerScrimController::class, 'showSeries']);
        Route::post('scrims/series/standings', [PlayerScrimController::class, 'seriesStandings']);
        Route::post('scrims/polls/vote', [PlayerScrimController::class, 'votePoll']);
        Route::post('scrims/sessions', [PlayerScrimController::class, 'openSessions']);
        Route::post('scrims/lobby', [PlayerScrimController::class, 'showLobby']);
        Route::post('scrims/book', [PlayerScrimController::class, 'book']);
        Route::post('scrims/bookings', [PlayerScrimController::class, 'myBookings']);
        Route::post('scrims/bookings/cancel', [PlayerScrimController::class, 'cancel']);
        Route::post('scrims/lookup', [PlayerScrimController::class, 'lookup']);
        Route::post('scrims/standings', [PlayerScrimController::class, 'sessionStandings']);
        Route::post('scrims/room', [PlayerScrimController::class, 'matchRoom']);
    });
});
