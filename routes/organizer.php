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
use App\Http\Controllers\Api\Organizer\OrganizerOrganizationApiController;
use App\Http\Controllers\Api\Organizer\OrganizerParticipationRequestController;
use App\Http\Controllers\Api\Organizer\OrganizerScrimController;
use App\Http\Controllers\Api\Organizer\OrganizerTournamentToolsController;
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

        // Organization profile
        Route::post('/organization', [OrganizerOrganizationApiController::class, 'show']);
        Route::post('/organization/update', [OrganizerOrganizationApiController::class, 'update']);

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
        Route::post('/scrims/standings', [OrganizerScrimController::class, 'seriesStandings']);
        Route::post('/scrims/point-systems/store', [OrganizerScrimController::class, 'storePointSystem']);
        Route::post('/scrims/point-systems/update', [OrganizerScrimController::class, 'updatePointSystem']);
        Route::post('/scrims/generate-sessions', [OrganizerScrimController::class, 'generateSessions']);
        Route::post('/scrims/sessions/store', [OrganizerScrimController::class, 'storeSession']);
        Route::post('/scrims/sessions/custom', [OrganizerScrimController::class, 'storeCustomSession']);
        Route::post('/scrims/sessions/update', [OrganizerScrimController::class, 'updateSession']);
        Route::post('/scrims/sessions/delete', [OrganizerScrimController::class, 'destroySession']);
        Route::post('/scrims/sessions/point-system', [OrganizerScrimController::class, 'updateSessionPointSystem']);
        Route::post('/scrims/bookings/approve', [OrganizerScrimController::class, 'approveBooking']);
        Route::post('/scrims/bookings/approve-all', [OrganizerScrimController::class, 'approveAllBookings']);
        Route::post('/scrims/bookings/reject', [OrganizerScrimController::class, 'rejectBooking']);
        Route::post('/scrims/sessions/lock', [OrganizerScrimController::class, 'lockSession']);
        Route::post('/scrims/sessions/unlock', [OrganizerScrimController::class, 'unlockSession']);
        Route::post('/scrims/sessions/matches/store', [OrganizerScrimController::class, 'createSessionMatch']);
        Route::post('/scrims/sessions/matches/generate', [OrganizerScrimController::class, 'generateMatches']);
        Route::post('/scrims/sessions/matches/delete', [OrganizerScrimController::class, 'destroyMatch']);
        Route::post('/scrims/sessions/matches/proofs', [OrganizerScrimController::class, 'matchProofs']);
        Route::post('/scrims/sessions/matches/proofs/review', [OrganizerScrimController::class, 'reviewMatchProof']);
        Route::post('/scrims/sessions/matches/proofs/ocr-parse', [OrganizerScrimController::class, 'ocrParseMatchProof']);
        Route::post('/scrims/sessions/update-slots', [OrganizerScrimController::class, 'updateSessionSlots']);
        Route::post('/scrims/sessions/import-match-teams', [OrganizerScrimController::class, 'importMatchTeams']);
        Route::post('/scrims/sessions/register-team', [OrganizerScrimController::class, 'registerTeam']);
        Route::post('/scrims/sessions/publish-room', [OrganizerScrimController::class, 'publishRoom']);
        Route::post('/scrims/players/store', [OrganizerScrimController::class, 'storePlayer']);
        Route::post('/scrims/players/update', [OrganizerScrimController::class, 'updatePlayer']);
        Route::post('/scrims/players/delete', [OrganizerScrimController::class, 'destroyPlayer']);
        Route::post('/scrims/polls', [OrganizerScrimController::class, 'listPolls']);
        Route::post('/scrims/polls/store', [OrganizerScrimController::class, 'storePoll']);
        Route::post('/scrims/polls/update', [OrganizerScrimController::class, 'updatePoll']);
        Route::post('/scrims/polls/status', [OrganizerScrimController::class, 'togglePollStatus']);
        Route::post('/scrims/polls/delete', [OrganizerScrimController::class, 'destroyPoll']);
        Route::get('/scrims/{scrim}/teams/import-template', [OrganizerScrimController::class, 'teamImportTemplate'])->whereNumber('scrim');
        Route::get('/scrims/sessions/{session}/teams/export', [OrganizerScrimController::class, 'teamExport'])->whereNumber('session');
        Route::post('/scrims/sessions/{session}/teams/import', [OrganizerScrimController::class, 'teamImport'])->whereNumber('session');

        // Subscription
        Route::get('/subscription/plans',   [OrganizerSubscriptionController::class, 'plans']);
        Route::get('/subscription/current', [OrganizerSubscriptionController::class, 'current']);
        Route::post('/subscription/initiate', [OrganizerSubscriptionController::class, 'initiate']);
        Route::post('/subscription/verify',   [OrganizerSubscriptionController::class, 'verify']);
        Route::post('/subscription/cancel',   [OrganizerSubscriptionController::class, 'cancel']);

        // Player search
        Route::get('/players/search', PlayerSearchController::class);

        // Tournaments
        Route::get('/tournaments',          [TournamentController::class, 'index']);
        Route::post('/tournaments',         [TournamentController::class, 'store']);
        Route::post('/tournaments/update',  [TournamentController::class, 'update']);
        Route::post('/tournaments/status',  [TournamentController::class, 'updateStatus']);
        Route::post('/tournaments/registration-toggle', [TournamentController::class, 'toggleRegistration']);

        // Tournament Polls
        Route::post('/tournaments/polls',        [OrganizerTournamentToolsController::class, 'polls']);
        Route::post('/tournaments/polls/store',  [OrganizerTournamentToolsController::class, 'storePoll']);
        Route::post('/tournaments/polls/update', [OrganizerTournamentToolsController::class, 'updatePoll']);
        Route::post('/tournaments/polls/status', [OrganizerTournamentToolsController::class, 'togglePollStatus']);
        Route::post('/tournaments/polls/delete', [OrganizerTournamentToolsController::class, 'destroyPoll']);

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
        Route::post('/groups/generate',    [OrganizerTournamentToolsController::class, 'generateGroups']);
        Route::post('/groups/auto-distribute', [OrganizerTournamentToolsController::class, 'autoDistribute']);
        Route::post('/groups/reset-seeding', [OrganizerTournamentToolsController::class, 'resetGroupSeeding']);
        Route::post('/groups/update',      [GroupController::class, 'update']);
        Route::post('/groups/delete',      [GroupController::class, 'destroy']);
        Route::post('/groups/add-team',    [GroupController::class, 'addTeam']);
        Route::post('/groups/remove-team', [GroupController::class, 'removeTeam']);

        // Matches
        Route::post('/matches',             [MatchController::class, 'store']);
        Route::post('/matches/generate',    [OrganizerTournamentToolsController::class, 'generateMatches']);
        Route::post('/matches/round-robin', [OrganizerTournamentToolsController::class, 'generateRoundRobin']);
        Route::post('/matches/update',      [MatchController::class, 'update']);
        Route::post('/matches/room',        [MatchController::class, 'updateRoom']);
        Route::post('/matches/proofs',      [OrganizerTournamentToolsController::class, 'proofs']);
        Route::post('/matches/proofs/review', [OrganizerTournamentToolsController::class, 'reviewProof']);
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
