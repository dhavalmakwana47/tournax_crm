<?php

declare(strict_types=1);

use App\Http\Controllers\Api\ForgotPasswordController;
use App\Http\Controllers\GameController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\LogoutController;
use App\Http\Controllers\Api\PlayerSearchController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\Tournament\RoundController;
use App\Http\Controllers\Api\Tournament\StageController;
use App\Http\Controllers\Api\Tournament\TournamentController;
use App\Http\Controllers\Api\Tournament\TournamentMetaController;
use App\Http\Controllers\Api\Tournament\TournamentTeamController;
use App\Http\Controllers\Api\Tournament\GroupController;
use App\Http\Controllers\Api\Tournament\MatchController;
use App\Http\Controllers\Api\Tournament\MatchResultController;
use App\Http\Controllers\Api\Tournament\PointSystemController;
use App\Http\Controllers\Api\Tournament\LeaderboardController;
use App\Http\Controllers\Api\ResendEmailOtpController;
use App\Http\Controllers\Api\ResetPasswordController;
use App\Http\Controllers\Api\VerifyEmailOtpController;
use App\Http\Controllers\Api\VerifyForgotPasswordOtpController;
use App\Http\Controllers\Api\DeleteAccountController;
use App\Http\Controllers\Api\TemplateController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {

    // Asset Proxy with CORS Headers for Template & Graphic Images
    Route::get('/template_assets/{path}', function (string $path) {
        $filePath = public_path("template_assets/{$path}");
        if (! file_exists($filePath)) {
            $filePath = public_path("template_assets/" . urldecode($path));
        }
        if (! file_exists($filePath)) {
            abort(404);
        }
        $mimeType = mime_content_type($filePath) ?: 'image/png';
        return response()->file($filePath, [
            'Content-Type' => $mimeType,
            'Access-Control-Allow-Origin' => '*',
            'Access-Control-Allow-Methods' => 'GET, OPTIONS',
            'Access-Control-Allow-Headers' => '*',
        ]);
    })->where('path', '.*');

    // Template Management — Protected by API Key ONLY
    Route::middleware('api_key')->group(function (): void {
        Route::get('/templates', [TemplateController::class, 'index']);
        Route::get('/templates/{id}', [TemplateController::class, 'show']);
        Route::post('/templates', [TemplateController::class, 'store']);
        Route::put('/templates/{id}', [TemplateController::class, 'update']);
        Route::delete('/templates/{id}', [TemplateController::class, 'destroy']);
        Route::post('/templates/{id}/duplicate', [TemplateController::class, 'duplicate']);
        Route::patch('/templates/{id}/rename', [TemplateController::class, 'rename']);
    });

    // Master Data
    Route::apiResource('games', GameController::class);

    // Auth — protected
    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/profile', [ProfileController::class, 'show']);
        Route::put('/profile', [ProfileController::class, 'update']);
        Route::post('/logout', LogoutController::class);

        // Account deletion (OTP-confirmed)
        Route::post('/account/delete/send-otp', [DeleteAccountController::class, 'sendOtp']);
        Route::post('/account/delete/confirm',  [DeleteAccountController::class, 'confirm']);

        // Player search (for Add Player dropdown)
        Route::get('/players/search', PlayerSearchController::class);

        // Tournaments
        Route::get('/tournaments/meta', TournamentMetaController::class);
        Route::get('/tournaments', [TournamentController::class, 'index']);
        Route::post('/tournaments', [TournamentController::class, 'store']);
        Route::post('/tournaments/show', [TournamentController::class, 'show']);
        Route::post('/tournaments/update', [TournamentController::class, 'update']);

        // Tournament Stages
        Route::post('/stages',          [StageController::class, 'store']);
        Route::post('/stages/list',     [StageController::class, 'index']);
        Route::post('/stages/show',     [StageController::class, 'show']);
        Route::post('/stages/update',   [StageController::class, 'update']);
        Route::post('/stages/delete',   [StageController::class, 'destroy']);

        // Tournament Rounds
        Route::post('/rounds',          [RoundController::class, 'store']);
        Route::post('/rounds/list',     [RoundController::class, 'index']);
        Route::post('/rounds/show',     [RoundController::class, 'show']);
        Route::post('/rounds/update',   [RoundController::class, 'update']);
        Route::post('/rounds/delete',   [RoundController::class, 'destroy']);

        // Tournament Groups
        Route::post('/groups',             [GroupController::class, 'store']);
        Route::post('/groups/list',        [GroupController::class, 'index']);
        Route::post('/groups/show',        [GroupController::class, 'show']);
        Route::post('/groups/update',      [GroupController::class, 'update']);
        Route::post('/groups/delete',      [GroupController::class, 'destroy']);
        Route::post('/groups/add-team',    [GroupController::class, 'addTeam']);
        Route::post('/groups/remove-team', [GroupController::class, 'removeTeam']);

        // Tournament Matches
        Route::post('/matches',             [MatchController::class, 'store']);
        Route::post('/matches/list',        [MatchController::class, 'index']);
        Route::post('/matches/show',        [MatchController::class, 'show']);
        Route::post('/matches/update',      [MatchController::class, 'update']);
        Route::post('/matches/delete',      [MatchController::class, 'destroy']);
        Route::post('/matches/add-team',    [MatchController::class, 'addTeam']);
        Route::post('/matches/remove-team', [MatchController::class, 'removeTeam']);

        // Tournament Match Results
        Route::post('/matches/results',             [MatchResultController::class, 'store']);
        Route::post('/matches/results/show',        [MatchResultController::class, 'show']);
        Route::post('/matches/results/delete',      [MatchResultController::class, 'destroy']);

        // Leaderboards
        Route::post('/leaderboard/match',           [LeaderboardController::class, 'match']);
        Route::post('/leaderboard/group',           [LeaderboardController::class, 'group']);
        Route::post('/leaderboard/round',           [LeaderboardController::class, 'round']);
        Route::post('/leaderboard/stage',           [LeaderboardController::class, 'stage']);
        Route::post('/leaderboard/tournament',      [LeaderboardController::class, 'tournament']);

        // Point Systems
        Route::post('/point-systems',        [PointSystemController::class, 'store']);
        Route::post('/point-systems/list',   [PointSystemController::class, 'index']);
        Route::post('/point-systems/show',   [PointSystemController::class, 'show']);
        Route::post('/point-systems/update', [PointSystemController::class, 'update']);
        Route::post('/point-systems/delete', [PointSystemController::class, 'destroy']);

        // Tournament Teams & Players (organizer only)
        Route::get('/tournaments/{tournament}/teams', [TournamentTeamController::class, 'index']);
        Route::post('/tournaments/{tournament}/teams', [TournamentTeamController::class, 'store']);
        Route::get('/tournaments/{tournament}/teams/{team}', [TournamentTeamController::class, 'show']);
        Route::put('/tournaments/{tournament}/teams/{team}', [TournamentTeamController::class, 'update']);
        Route::get('/tournaments/{tournament}/teams/{team}/players', [TournamentTeamController::class, 'players']);
        Route::post('/tournaments/{tournament}/teams/{team}/players', [TournamentTeamController::class, 'storePlayer']);
        Route::get('/tournaments/{tournament}/teams/{team}/players/{player}', [TournamentTeamController::class, 'showPlayer']);
        Route::put('/tournaments/{tournament}/teams/{team}/players/{player}', [TournamentTeamController::class, 'updatePlayer']);
        Route::delete('/tournaments/{tournament}/teams/{team}/players/{player}', [TournamentTeamController::class, 'destroyPlayer']);
        Route::delete('/tournaments/{tournament}/teams/{team}', [TournamentTeamController::class, 'destroyTeam']);
    });

    // Auth — public, rate limited

    // Login 
    Route::middleware('throttle:login')->post('/login', LoginController::class);

    // Register
    Route::middleware('throttle:register')->post('/register', RegisterController::class);
    Route::middleware('throttle:otp')->group(function (): void {
        Route::post('/verify-email-otp', VerifyEmailOtpController::class);
        Route::post('/resend-email-otp', ResendEmailOtpController::class);
    });

    // Forgot password
    Route::middleware('throttle:otp')->group(function (): void {
        Route::post('/forgot-password',            ForgotPasswordController::class);
        Route::post('/verify-forgot-password-otp', VerifyForgotPasswordOtpController::class);
        Route::post('/reset-password',             ResetPasswordController::class);
    });
});
