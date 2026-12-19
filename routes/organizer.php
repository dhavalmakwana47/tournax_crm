<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DeleteAccountController;
use App\Http\Controllers\Api\PlayerSearchController;
use App\Http\Controllers\Api\Tournament\GroupController;
use App\Http\Controllers\Api\Tournament\LeaderboardController;
use App\Http\Controllers\Api\Tournament\MatchController;
use App\Http\Controllers\Api\Tournament\MatchResultController;
use App\Http\Controllers\Api\Tournament\PointSystemController;
use App\Http\Controllers\Api\Tournament\RoundController;
use App\Http\Controllers\Api\Tournament\StageController;
use App\Http\Controllers\Api\Tournament\TournamentController;
use App\Http\Controllers\Api\Tournament\TournamentMetaController;
use App\Http\Controllers\Api\Tournament\TournamentTeamController;
use App\Http\Controllers\Api\Organizer\OrganizerDashboardController;
use App\Http\Controllers\Api\Organizer\OrganizerParticipationRequestController;
use App\Http\Controllers\Api\Organizer\OrganizerScrimController;
use App\Http\Controllers\OrganizerSubscriptionController;
use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'update_activity'])->group(function (): void {

    Route::prefix('organizer')->group(function (): void {
        Route::get('/tournaments/meta', TournamentMetaController::class);
        Route::post('/tournaments/show',    [TournamentController::class, 'show']);

        Route::post('/stages/list',   [StageController::class, 'index']);
        Route::post('/stages/show',   [StageController::class, 'show']);

        Route::post('/rounds/list',   [RoundController::class, 'index']);
        Route::post('/rounds/show',   [RoundController::class, 'show']);

        Route::post('/groups/list',        [GroupController::class, 'index']);
        Route::post('/groups/show',        [GroupController::class, 'show']);

        Route::post('/matches/list',        [MatchController::class, 'index']);
        Route::post('/matches/show',        [MatchController::class, 'show']);

        // Leaderboards
        Route::post('/leaderboard/match',      [LeaderboardController::class, 'match']);
        Route::post('/leaderboard/group',      [LeaderboardController::class, 'group']);
        Route::post('/leaderboard/round',      [LeaderboardController::class, 'round']);
        Route::post('/leaderboard/stage',      [LeaderboardController::class, 'stage']);
        Route::post('/leaderboard/tournament', [LeaderboardController::class, 'tournament']);
    });
});

Route::middleware(['auth:sanctum', 'update_activity', 'organizer'])->group(function (): void {
    Route::prefix('organizer')->group(function (): void {

        // Dashboard
        Route::post('/dashboard', OrganizerDashboardController::class);

        // Participation requests
        Route::post('/participation-requests', [OrganizerParticipationRequestController::class, 'index']);
        Route::post('/participation-requests/approve', [OrganizerParticipationRequestController::class, 'approve']);
        Route::post('/participation-requests/reject', [OrganizerParticipationRequestController::class, 'reject']);

        // Scrims
        Route::get('/scrims/meta', [OrganizerScrimController::class, 'meta']);
        Route::post('/scrims', [OrganizerScrimController::class, 'index']);
        Route::post('/scrims/store', [OrganizerScrimController::class, 'store']);
        Route::post('/scrims/show', [OrganizerScrimController::class, 'show']);
        Route::post('/scrims/update', [OrganizerScrimController::class, 'update']);
        Route::post('/scrims/activate', [OrganizerScrimController::class, 'activate']);
        Route::post('/scrims/pause', [OrganizerScrimController::class, 'pause']);
        Route::post('/scrims/close', [OrganizerScrimController::class, 'close']);
        Route::post('/scrims/generate-sessions', [OrganizerScrimController::class, 'generateSessions']);
        Route::post('/scrims/bookings/approve', [OrganizerScrimController::class, 'approveBooking']);
        Route::post('/scrims/bookings/reject', [OrganizerScrimController::class, 'rejectBooking']);
        Route::post('/scrims/sessions/lock', [OrganizerScrimController::class, 'lockSession']);
        Route::post('/scrims/sessions/unlock', [OrganizerScrimController::class, 'unlockSession']);
        Route::post('/scrims/sessions/matches/store', [OrganizerScrimController::class, 'createSessionMatch']);
        Route::post('/scrims/sessions/register-team', [OrganizerScrimController::class, 'registerTeam']);
        Route::post('/scrims/sessions/publish-room', [OrganizerScrimController::class, 'publishRoom']);

        // Subscription
        Route::get('/subscription/plans',   [OrganizerSubscriptionController::class, 'plans']);
        Route::get('/subscription/current', [OrganizerSubscriptionController::class, 'current']);
        Route::post('/subscription/initiate', [OrganizerSubscriptionController::class, 'initiate']);
        Route::post('/subscription/verify',   [OrganizerSubscriptionController::class, 'verify']);

        // Player search
        Route::get('/players/search', PlayerSearchController::class);

        // Tournaments
        Route::get('/tournaments',          [TournamentController::class, 'index']);
        Route::post('/tournaments',         [TournamentController::class, 'store']);
        Route::post('/tournaments/update',  [TournamentController::class, 'update']);

        // Stages
        Route::post('/stages',        [StageController::class, 'store']);
        Route::post('/stages/update', [StageController::class, 'update']);
        Route::post('/stages/delete', [StageController::class, 'destroy']);

        // Rounds
        Route::post('/rounds',        [RoundController::class, 'store']);
        Route::post('/rounds/update', [RoundController::class, 'update']);
        Route::post('/rounds/delete', [RoundController::class, 'destroy']);

        // Groups
        Route::post('/groups',             [GroupController::class, 'store']);
        Route::post('/groups/update',      [GroupController::class, 'update']);
        Route::post('/groups/delete',      [GroupController::class, 'destroy']);
        Route::post('/groups/add-team',    [GroupController::class, 'addTeam']);
        Route::post('/groups/remove-team', [GroupController::class, 'removeTeam']);

        // Matches
        Route::post('/matches',             [MatchController::class, 'store']);
        Route::post('/matches/update',      [MatchController::class, 'update']);
        Route::post('/matches/delete',      [MatchController::class, 'destroy']);
        Route::post('/matches/add-team',    [MatchController::class, 'addTeam']);
        Route::post('/matches/remove-team', [MatchController::class, 'removeTeam']);
        Route::post('/matches/update-slots', [MatchController::class, 'updateSlots']);

        // Match Results
        Route::post('/matches/results',        [MatchResultController::class, 'store']);
        Route::post('/matches/results/show',   [MatchResultController::class, 'show']);
        Route::post('/matches/results/delete', [MatchResultController::class, 'destroy']);


        // Point Systems
        Route::post('/point-systems',        [PointSystemController::class, 'store']);
        Route::post('/point-systems/list',   [PointSystemController::class, 'index']);
        Route::post('/point-systems/show',   [PointSystemController::class, 'show']);
        Route::post('/point-systems/update', [PointSystemController::class, 'update']);
        Route::post('/point-systems/delete', [PointSystemController::class, 'destroy']);

        // Tournament Teams & Players
        Route::get('/tournaments/{tournament}/teams',                                    [TournamentTeamController::class, 'index']);
        Route::post('/tournaments/{tournament}/teams',                                   [TournamentTeamController::class, 'store']);
        Route::get('/tournaments/{tournament}/teams/{team}',                             [TournamentTeamController::class, 'show']);
        Route::put('/tournaments/{tournament}/teams/{team}',                             [TournamentTeamController::class, 'update']);
        Route::delete('/tournaments/{tournament}/teams/{team}',                          [TournamentTeamController::class, 'destroyTeam']);
        Route::get('/tournaments/{tournament}/teams/{team}/players',                     [TournamentTeamController::class, 'players']);
        Route::post('/tournaments/{tournament}/teams/{team}/players',                    [TournamentTeamController::class, 'storePlayer']);
        Route::get('/tournaments/{tournament}/teams/{team}/players/{player}',            [TournamentTeamController::class, 'showPlayer']);
        Route::put('/tournaments/{tournament}/teams/{team}/players/{player}',            [TournamentTeamController::class, 'updatePlayer']);
        Route::delete('/tournaments/{tournament}/teams/{team}/players/{player}',         [TournamentTeamController::class, 'destroyPlayer']);
    });
});
