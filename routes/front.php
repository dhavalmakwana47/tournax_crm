<?php

use App\Http\Controllers\Api\PlayerSearchController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DonationController;
use App\Http\Controllers\ObsOverlayController;
use App\Http\Controllers\OrganizerDashboardController;
use App\Http\Controllers\OrganizerGroupController;
use App\Http\Controllers\OrganizerLiveMatchController;
use App\Http\Controllers\OrganizerMatchController;
use App\Http\Controllers\OrganizerMatchProofController;
use App\Http\Controllers\OrganizerMatchResultController;
use App\Http\Controllers\OrganizerMatchResultImportController;
use App\Http\Controllers\OrganizerMatchTeamController;
use App\Http\Controllers\OrganizerMyPlanController;
use App\Http\Controllers\OrganizerOrganizationController;
use App\Http\Controllers\OrganizerPointSystemController;
use App\Http\Controllers\OrganizerRoundController;
use App\Http\Controllers\OrganizerSeedingController;
use App\Http\Controllers\OrganizerStageController;
use App\Http\Controllers\OrganizerSubscriptionController;
use App\Http\Controllers\OrganizerTeamController;
use App\Http\Controllers\OrganizerTeamImportController;
use App\Http\Controllers\OrganizerTemplateController;
use App\Http\Controllers\OrganizerScrimController;
use App\Http\Controllers\OrganizerScrimPollController;
use App\Http\Controllers\OrganizerScrimTeamImportController;
use App\Http\Controllers\OrganizerTournamentController;
use App\Http\Controllers\PlayerScrimController;
use App\Http\Controllers\PublicScrimController;
use App\Http\Controllers\PublicScrimPollController;
use App\Http\Controllers\OrganizerTournamentCopilotController;
use App\Http\Controllers\OrganizerTournamentParticipationController;
use App\Http\Controllers\OrganizerTournamentPollController;
use App\Http\Controllers\PlayerCalendarController;
use App\Http\Controllers\PlayerCheckInController;
use App\Http\Controllers\PlayerDashboardController;
use App\Http\Controllers\PlayerMatchProofController;
use App\Http\Controllers\PlayerMatchesController;
use App\Http\Controllers\PlayerNotificationController;
use App\Http\Controllers\PlayerPushSubscriptionController;
use App\Http\Controllers\PlayerRequestsController;
use App\Http\Controllers\PlayerSquadController;
use App\Http\Controllers\PlayerStatsController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PortalForgotPasswordController;
use App\Http\Controllers\PortalGoogleAuthController;
use App\Http\Controllers\PortalMobileHandoffController;
use App\Http\Controllers\PortalProfileController;
use App\Http\Controllers\PricingController;
use App\Http\Controllers\PublicBlogController;
use App\Http\Controllers\PublicPageController;
use App\Http\Controllers\PublicPlayerController;
use App\Http\Controllers\PublicTemplateController;
use App\Http\Controllers\PublicTournamentController;
use App\Http\Controllers\PublicTournamentParticipationController;
use App\Http\Controllers\PublicTournamentPollController;
use App\Http\Controllers\RobotsController;
use App\Http\Controllers\SitemapController;
use Illuminate\Support\Facades\Route;

// Guest-only
Route::middleware('guest')->group(function () {
    Route::get('/portal/login', [PortalAuthController::class, 'loginForm'])->name('portal.login');
    Route::post('/portal/login', [PortalAuthController::class, 'login']);
    Route::get('/portal/register', [PortalAuthController::class, 'registerForm'])->name('portal.register');
    Route::post('/portal/register', [PortalAuthController::class, 'register']);
    Route::get('/portal/auth/google/redirect', [PortalGoogleAuthController::class, 'redirect'])->name('portal.auth.google.redirect');
    Route::get('/portal/auth/google/callback', [PortalGoogleAuthController::class, 'callback'])->name('portal.auth.google.callback');
    Route::get('/portal/verify-otp', [PortalAuthController::class, 'verifyOtpForm'])->name('portal.verify-otp');
    Route::get('/portal/forgot-password', [PortalForgotPasswordController::class, 'forgotForm'])->name('portal.forgot-password');
    Route::post('/portal/reset-password', [PortalForgotPasswordController::class, 'resetPassword'])->name('portal.reset-password');

    Route::middleware('throttle:otp')->group(function () {
        Route::post('/portal/verify-otp', [PortalAuthController::class, 'verifyOtp'])->name('portal.verify-otp.submit');
        Route::post('/portal/resend-otp', [PortalAuthController::class, 'resendOtp'])->name('portal.resend-otp');
        Route::post('/portal/forgot-password', [PortalForgotPasswordController::class, 'sendOtp'])->name('portal.forgot-password.send');
        Route::post('/portal/forgot-password/resend', [PortalForgotPasswordController::class, 'resendOtp'])->name('portal.forgot-password.resend');
        Route::post('/portal/forgot-password/verify-otp', [PortalForgotPasswordController::class, 'verifyOtp'])->name('portal.forgot-password.verify');
    });
});

// Mobile app -> Web SSO one-time handoff (must work whether guest or already logged in)
Route::get('/auth/mobile-handoff', PortalMobileHandoffController::class)
    ->middleware('throttle:20,1')
    ->name('portal.mobile-handoff');

// Public pages & Technical SEO
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', RobotsController::class)->name('robots');

Route::get('/', [PublicPageController::class, 'home'])->name('home');
Route::get('/features', [PublicPageController::class, 'features'])->name('features');
Route::get('/tournaments', [PublicTournamentController::class, 'index'])->name('tournaments.index');
Route::get('/tournaments/game/{slug}', [PublicTournamentController::class, 'byGame'])->name('tournaments.by-game');
Route::get('/tournaments/{slug}', [PublicTournamentController::class, 'show'])->name('tournaments.show');
Route::get('/tournaments/{slug}/stages/{stage}', [PublicTournamentController::class, 'stageDetails'])
    ->whereNumber('stage')
    ->middleware('throttle:60,1')
    ->name('tournaments.stages.show');
Route::get('/tournaments/{slug}/register', [PublicTournamentParticipationController::class, 'show'])->name('tournaments.register');
Route::post('/tournaments/{slug}/register', [PublicTournamentParticipationController::class, 'store'])
    ->middleware(['auth', 'role:Player', 'throttle:15,1'])
    ->name('tournaments.register.store');
Route::post('/tournaments/{slug}/polls/{poll}/vote', [PublicTournamentPollController::class, 'vote'])
    ->whereNumber('poll')
    ->middleware('throttle:30,1')
    ->name('tournaments.polls.vote');

Route::get('/scrims/{slug}', [PublicScrimController::class, 'show'])->name('scrims.show');
Route::get('/scrims/{slug}/slots/{session}/leaderboard', [PublicScrimController::class, 'leaderboard'])
    ->whereNumber('session')
    ->name('scrims.leaderboard');
Route::get('/scrims/{slug}/register', [PublicScrimController::class, 'register'])->name('scrims.register');
Route::post('/scrims/{slug}/register', [PublicScrimController::class, 'store'])
    ->middleware(['auth', 'role:Player', 'throttle:15,1'])
    ->name('scrims.register.store');
Route::post('/scrims/{slug}/polls/{poll}/vote', [PublicScrimPollController::class, 'vote'])
    ->whereNumber('poll')
    ->middleware('throttle:30,1')
    ->name('scrims.polls.vote');

Route::get('/players/{username}', [PublicPlayerController::class, 'show'])
    ->where('username', '[a-zA-Z0-9_.-]+')
    ->name('players.show');

// Public Esports Editorial / Blog & News Hub
Route::get('/blog', [PublicBlogController::class, 'index'])->name('blog.index');
Route::get('/news', [PublicBlogController::class, 'index'])->name('news.index');
Route::get('/blog/category/{slug}', [PublicBlogController::class, 'category'])->name('blog.category');
Route::get('/blog/tag/{slug}', [PublicBlogController::class, 'tag'])->name('blog.tag');
Route::get('/blog/{slug}', [PublicBlogController::class, 'show'])->name('blog.show');
Route::get('/news/{slug}', [PublicBlogController::class, 'redirectNewsShow'])->name('news.show');
Route::get('/privacy-policy', [PublicPageController::class, 'privacyPolicy'])->name('privacy-policy');
Route::get('/faq', [PublicPageController::class, 'faq'])->name('faq');
Route::get('/pricing', PricingController::class)->name('pricing');
Route::get('/download-beta', [PublicPageController::class, 'downloadBeta'])->name('download-beta');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
Route::get('/donate', [DonationController::class, 'show'])->name('donate');
Route::post('/donate/initiate', [DonationController::class, 'initiate'])->name('donate.initiate');
Route::post('/donate/verify', [DonationController::class, 'verify'])->name('donate.verify');

// Public OBS Live Broadcast Overlay routes (token-gated, no auth required for OBS Browser Source)
Route::get('/obs/{token}', [ObsOverlayController::class, 'show'])->name('obs.overlay');
Route::get('/obs/{token}/data', [ObsOverlayController::class, 'data'])->name('obs.overlay.data');

// Public read-only poster templates (used by Download Poster on public standings pages)
Route::get('/poster-templates', [PublicTemplateController::class, 'index'])
    ->middleware('throttle:60,1')
    ->name('poster-templates.index');

// Authenticated portal dashboards
Route::middleware('auth')->group(function () {
    Route::middleware('role:Organizer')->group(function () {
        Route::get('/organizer/dashboard', OrganizerDashboardController::class)->name('organizer.dashboard');
        Route::get('/organizer/templates', [OrganizerTemplateController::class, 'index'])->name('organizer.templates.index');
        Route::get('/organizer/my-plan', OrganizerMyPlanController::class)->name('organizer.my-plan');

        // Subscription purchase (web session auth — called from Inertia pages via axios)
        Route::get('/organizer/subscription/plans', [OrganizerSubscriptionController::class, 'plans'])->name('organizer.subscription.plans');
        Route::get('/organizer/subscription/current', [OrganizerSubscriptionController::class, 'current'])->name('organizer.subscription.current');
        Route::post('/organizer/subscription/initiate', [OrganizerSubscriptionController::class, 'initiate'])->name('organizer.subscription.initiate');
        Route::post('/organizer/subscription/verify', [OrganizerSubscriptionController::class, 'verify'])->name('organizer.subscription.verify');
        Route::post('/organizer/subscription/cancel', [OrganizerMyPlanController::class, 'cancel'])->name('organizer.subscription.cancel');
        Route::get('/organizer/profile', [PortalProfileController::class, 'editOrganizer'])->name('organizer.profile.edit');
        Route::put('/organizer/profile', [PortalProfileController::class, 'update'])->name('organizer.profile.update');
        Route::put('/organizer/profile/password', [PortalProfileController::class, 'updatePassword'])->name('organizer.profile.password');
        Route::put('/organizer/profile/gemini-key', [PortalProfileController::class, 'updateGeminiKey'])->name('organizer.profile.gemini-key');
        Route::get('/organizer/organization', [OrganizerOrganizationController::class, 'edit'])->name('organizer.organization.edit');
        Route::put('/organizer/organization', [OrganizerOrganizationController::class, 'update'])->name('organizer.organization.update');
        Route::get('/organizer/scrims', [OrganizerScrimController::class, 'index'])->name('organizer.scrims.index');
        Route::get('/organizer/scrims/create', [OrganizerScrimController::class, 'create'])->name('organizer.scrims.create');
        Route::post('/organizer/scrims', [OrganizerScrimController::class, 'store'])->name('organizer.scrims.store');
        Route::get('/organizer/scrims/{scrim}', [OrganizerScrimController::class, 'show'])->name('organizer.scrims.show')->whereNumber('scrim');
        Route::put('/organizer/scrims/{scrim}', [OrganizerScrimController::class, 'update'])->name('organizer.scrims.update')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/point-systems', [OrganizerScrimController::class, 'storePointSystem'])->name('organizer.scrims.point-systems.store')->whereNumber('scrim');
        Route::put('/organizer/scrims/{scrim}/point-systems', [OrganizerScrimController::class, 'updatePointSystem'])->name('organizer.scrims.point-systems.update')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/activate', [OrganizerScrimController::class, 'activate'])->name('organizer.scrims.activate')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/pause', [OrganizerScrimController::class, 'pause'])->name('organizer.scrims.pause')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/close', [OrganizerScrimController::class, 'close'])->name('organizer.scrims.close')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/generate-sessions', [OrganizerScrimController::class, 'generateSessions'])->name('organizer.scrims.generate')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/sessions', [OrganizerScrimController::class, 'storeSession'])->name('organizer.scrims.sessions.store')->whereNumber('scrim');
        Route::post('/organizer/scrims/{scrim}/sessions/custom', [OrganizerScrimController::class, 'storeCustomSession'])->name('organizer.scrims.sessions.custom')->whereNumber('scrim');
        Route::post('/organizer/scrims/bookings/{booking}/approve', [OrganizerScrimController::class, 'approveBooking'])->name('organizer.scrims.bookings.approve')->whereNumber('booking');
        Route::post('/organizer/scrims/bookings/{booking}/reject', [OrganizerScrimController::class, 'rejectBooking'])->name('organizer.scrims.bookings.reject')->whereNumber('booking');
        Route::post('/organizer/scrims/sessions/{session}/lock', [OrganizerScrimController::class, 'lockSession'])->name('organizer.scrims.sessions.lock')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/unlock', [OrganizerScrimController::class, 'unlockSession'])->name('organizer.scrims.sessions.unlock')->whereNumber('session');
        Route::put('/organizer/scrims/sessions/{session}', [OrganizerScrimController::class, 'updateSession'])->name('organizer.scrims.sessions.update')->whereNumber('session');
        Route::delete('/organizer/scrims/sessions/{session}', [OrganizerScrimController::class, 'destroySession'])->name('organizer.scrims.sessions.destroy')->whereNumber('session');
        Route::put('/organizer/scrims/sessions/{session}/point-system', [OrganizerScrimController::class, 'updateSessionPointSystem'])->name('organizer.scrims.sessions.point-system')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/matches', [OrganizerScrimController::class, 'storeMatch'])->name('organizer.scrims.sessions.matches.store')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/matches/generate', [OrganizerScrimController::class, 'generateMatches'])->name('organizer.scrims.sessions.matches.generate')->whereNumber('session');
        Route::delete('/organizer/scrims/sessions/{session}/matches', [OrganizerScrimController::class, 'destroyMatch'])->name('organizer.scrims.sessions.matches.destroy')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/update-slots', [OrganizerScrimController::class, 'updateSessionSlots'])->name('organizer.scrims.sessions.update-slots')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/import-match-teams', [OrganizerScrimController::class, 'importMatchTeams'])->name('organizer.scrims.sessions.import-match-teams')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/register-team', [OrganizerScrimController::class, 'registerTeam'])->name('organizer.scrims.sessions.register-team')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/publish-room', [OrganizerScrimController::class, 'publishRoom'])->name('organizer.scrims.sessions.publish-room')->whereNumber('session');
        Route::post('/organizer/scrims/{scrim}/players', [OrganizerScrimController::class, 'storePlayer'])->name('organizer.scrims.players.store')->whereNumber('scrim');
        Route::put('/organizer/scrims/{scrim}/players', [OrganizerScrimController::class, 'updatePlayer'])->name('organizer.scrims.players.update')->whereNumber('scrim');
        Route::delete('/organizer/scrims/{scrim}/players', [OrganizerScrimController::class, 'destroyPlayer'])->name('organizer.scrims.players.destroy')->whereNumber('scrim');
        Route::get('/organizer/scrims/{scrim}/teams/import-template', [OrganizerScrimTeamImportController::class, 'template'])->name('organizer.scrims.teams.import-template')->whereNumber('scrim');
        Route::get('/organizer/scrims/sessions/{session}/teams/export', [OrganizerScrimTeamImportController::class, 'export'])->name('organizer.scrims.teams.export')->whereNumber('session');
        Route::post('/organizer/scrims/sessions/{session}/teams/import', [OrganizerScrimTeamImportController::class, 'store'])->name('organizer.scrims.teams.import')->whereNumber('session');
        Route::post('/organizer/scrims/{scrim}/polls', [OrganizerScrimPollController::class, 'store'])->name('organizer.scrims.polls.store')->whereNumber('scrim');
        Route::put('/organizer/scrims/{scrim}/polls/{poll}', [OrganizerScrimPollController::class, 'update'])->name('organizer.scrims.polls.update')->whereNumber(['scrim', 'poll']);
        Route::patch('/organizer/scrims/{scrim}/polls/{poll}/status', [OrganizerScrimPollController::class, 'toggleStatus'])->name('organizer.scrims.polls.status')->whereNumber(['scrim', 'poll']);
        Route::delete('/organizer/scrims/{scrim}/polls/{poll}', [OrganizerScrimPollController::class, 'destroy'])->name('organizer.scrims.polls.destroy')->whereNumber(['scrim', 'poll']);

        Route::get('/organizer/tournaments', [OrganizerTournamentController::class, 'index'])->name('organizer.tournaments.index');
        Route::get('/organizer/tournaments/create', [OrganizerTournamentController::class, 'create'])->name('organizer.tournaments.create');
        Route::post('/organizer/tournaments/copilot/generate', [OrganizerTournamentCopilotController::class, 'generate'])
            ->name('organizer.tournaments.copilot.generate');
        Route::post('/organizer/tournaments/copilot/apply', [OrganizerTournamentCopilotController::class, 'applyBlueprint'])
            ->name('organizer.tournaments.copilot.apply');
        Route::post('/organizer/tournaments', [OrganizerTournamentController::class, 'store'])->name('organizer.tournaments.store');
        Route::get('/organizer/tournaments/{tournament}', [OrganizerTournamentController::class, 'show'])->name('organizer.tournaments.show');
        Route::get('/organizer/tournaments/{tournament}/edit', [OrganizerTournamentController::class, 'edit'])->name('organizer.tournaments.edit');
        Route::put('/organizer/tournaments/{tournament}', [OrganizerTournamentController::class, 'update'])->name('organizer.tournaments.update');
        Route::patch('/organizer/tournaments/{tournament}/status', [OrganizerTournamentController::class, 'updateStatus'])->name('organizer.tournaments.status');
        Route::patch('/organizer/tournaments/{tournament}/registration-toggle', [OrganizerTournamentParticipationController::class, 'toggle'])
            ->name('organizer.tournaments.registration-toggle');
        Route::post('/organizer/tournaments/{tournament}/polls', [OrganizerTournamentPollController::class, 'store'])
            ->whereNumber('tournament')
            ->name('organizer.tournaments.polls.store');
        Route::put('/organizer/tournaments/{tournament}/polls/{poll}', [OrganizerTournamentPollController::class, 'update'])
            ->whereNumber(['tournament', 'poll'])
            ->name('organizer.tournaments.polls.update');
        Route::patch('/organizer/tournaments/{tournament}/polls/{poll}/status', [OrganizerTournamentPollController::class, 'toggleStatus'])
            ->whereNumber(['tournament', 'poll'])
            ->name('organizer.tournaments.polls.status');
        Route::delete('/organizer/tournaments/{tournament}/polls/{poll}', [OrganizerTournamentPollController::class, 'destroy'])
            ->whereNumber(['tournament', 'poll'])
            ->name('organizer.tournaments.polls.destroy');
        Route::get('/organizer/participation-requests', [OrganizerTournamentParticipationController::class, 'index'])
            ->name('organizer.participation-requests.index');
        Route::post('/organizer/participation-requests/approve', [OrganizerTournamentParticipationController::class, 'approve'])
            ->name('organizer.participation-requests.approve');
        Route::post('/organizer/participation-requests/reject', [OrganizerTournamentParticipationController::class, 'reject'])
            ->name('organizer.participation-requests.reject');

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
        Route::post('/organizer/matches/generate', [OrganizerMatchController::class, 'generate'])->name('organizer.matches.generate');
        Route::post('/organizer/matches/round-robin', [OrganizerMatchController::class, 'generateRoundRobin'])->name('organizer.matches.round-robin');
        Route::put('/organizer/matches', [OrganizerMatchController::class, 'update'])->name('organizer.matches.update');
        Route::patch('/organizer/matches/room', [OrganizerMatchController::class, 'updateRoom'])->name('organizer.matches.room');
        Route::delete('/organizer/matches', [OrganizerMatchController::class, 'destroy'])->name('organizer.matches.destroy');
        Route::post('/organizer/matches/add-team', [OrganizerMatchTeamController::class, 'addTeam'])->name('organizer.matches.add-team');
        Route::post('/organizer/matches/remove-team', [OrganizerMatchTeamController::class, 'removeTeam'])->name('organizer.matches.remove-team');
        Route::post('/organizer/matches/update-slots', [OrganizerMatchTeamController::class, 'updateSlots'])->name('organizer.matches.update-slots');
        Route::post('/organizer/matches/import-group-teams', [OrganizerMatchTeamController::class, 'importGroupTeams'])->name('organizer.matches.import-group-teams');
        Route::post('/organizer/matches/results', [OrganizerMatchResultController::class, 'store'])->name('organizer.matches.results.store');
        Route::delete('/organizer/matches/results', [OrganizerMatchResultController::class, 'destroy'])->name('organizer.matches.results.destroy');
        Route::get('/organizer/matches/{match}/results/import-template', [OrganizerMatchResultImportController::class, 'template'])
            ->whereNumber('match')
            ->name('organizer.matches.results.import-template');
        Route::get('/organizer/matches/{match}/results/export', [OrganizerMatchResultImportController::class, 'export'])
            ->whereNumber('match')
            ->name('organizer.matches.results.export');
        Route::post('/organizer/matches/results/import', [OrganizerMatchResultImportController::class, 'store'])->name('organizer.matches.results.import');
        Route::post('/organizer/matches/results/ocr-parse', [OrganizerMatchResultImportController::class, 'ocrParse'])->name('organizer.matches.results.ocr-parse');
        Route::get('/organizer/matches/{match}/proofs', [OrganizerMatchProofController::class, 'index'])
            ->whereNumber('match')
            ->name('organizer.matches.proofs');
        Route::patch('/organizer/matches/submissions/{submission}/review', [OrganizerMatchProofController::class, 'review'])
            ->whereNumber('submission')
            ->name('organizer.matches.submissions.review');
        Route::post('/organizer/matches/submissions/{submission}/ocr-parse', [OrganizerMatchProofController::class, 'ocrParse'])
            ->whereNumber('submission')
            ->name('organizer.matches.submissions.ocr-parse');

        // Live match scoring & OBS broadcast control
        Route::get('/organizer/matches/{match}/live', [OrganizerLiveMatchController::class, 'show'])->name('organizer.matches.live');
        Route::get('/organizer/matches/{match}/live/state', [OrganizerLiveMatchController::class, 'state'])->name('organizer.matches.live.state');
        Route::post('/organizer/matches/{match}/live/start', [OrganizerLiveMatchController::class, 'start'])->name('organizer.matches.live.start');
        Route::post('/organizer/matches/{match}/live/load-submitted', [OrganizerLiveMatchController::class, 'loadSubmitted'])->name('organizer.matches.live.load-submitted');
        Route::post('/organizer/matches/{match}/live/update', [OrganizerLiveMatchController::class, 'update'])->name('organizer.matches.live.update');
        Route::post('/organizer/matches/{match}/live/reset', [OrganizerLiveMatchController::class, 'reset'])->name('organizer.matches.live.reset');
        Route::post('/organizer/matches/{match}/live/finalize', [OrganizerLiveMatchController::class, 'finalize'])->name('organizer.matches.live.finalize');

        // Team & Player Roster management
        Route::post('/organizer/teams', [OrganizerTeamController::class, 'storeTeam'])->name('organizer.teams.store');
        Route::get('/organizer/tournaments/{tournament}/teams/import-template', [OrganizerTeamImportController::class, 'template'])
            ->whereNumber('tournament')
            ->name('organizer.teams.import-template');
        Route::get('/organizer/tournaments/{tournament}/teams/export', [OrganizerTeamImportController::class, 'export'])
            ->whereNumber('tournament')
            ->name('organizer.teams.export');
        Route::post('/organizer/teams/import', [OrganizerTeamImportController::class, 'store'])->name('organizer.teams.import');
        Route::put('/organizer/teams', [OrganizerTeamController::class, 'updateTeam'])->name('organizer.teams.update');
        Route::delete('/organizer/teams', [OrganizerTeamController::class, 'destroyTeam'])->name('organizer.teams.destroy');

        Route::get('/organizer/players/search', PlayerSearchController::class)->name('organizer.players.search');
        Route::post('/organizer/players', [OrganizerTeamController::class, 'storePlayer'])->name('organizer.players.store');
        Route::put('/organizer/players', [OrganizerTeamController::class, 'updatePlayer'])->name('organizer.players.update');
        Route::delete('/organizer/players', [OrganizerTeamController::class, 'destroyPlayer'])->name('organizer.players.destroy');

        Route::post('/organizer/groups/assign-team', [OrganizerTeamController::class, 'assignToGroup'])->name('organizer.groups.assign-team');
        Route::post('/organizer/groups/remove-team', [OrganizerTeamController::class, 'removeFromGroup'])->name('organizer.groups.remove-team');
        Route::post('/organizer/groups/bulk-assign', [OrganizerSeedingController::class, 'bulkAssign'])->name('organizer.groups.bulk-assign');
        Route::post('/organizer/groups/auto-distribute', [OrganizerSeedingController::class, 'autoDistribute'])->name('organizer.groups.auto-distribute');
        Route::post('/organizer/groups/reset-seeding', [OrganizerSeedingController::class, 'resetGroup'])->name('organizer.groups.reset-seeding');
        Route::get('/organizer/rounds/{round}/seeding/import-template', [OrganizerSeedingController::class, 'template'])
            ->whereNumber('round')
            ->name('organizer.seeding.import-template');
        Route::get('/organizer/rounds/{round}/seeding/export', [OrganizerSeedingController::class, 'export'])
            ->whereNumber('round')
            ->name('organizer.seeding.export');
        Route::post('/organizer/rounds/seeding/import', [OrganizerSeedingController::class, 'import'])->name('organizer.seeding.import');

        // Point Systems management
        Route::post('/organizer/point-systems', [OrganizerPointSystemController::class, 'store'])->name('organizer.point-systems.store');
        Route::put('/organizer/point-systems', [OrganizerPointSystemController::class, 'update'])->name('organizer.point-systems.update');
        Route::delete('/organizer/point-systems', [OrganizerPointSystemController::class, 'destroy'])->name('organizer.point-systems.destroy');
    });

    Route::middleware('role:Player')->group(function () {
        Route::get('/player/dashboard', PlayerDashboardController::class)->name('player.dashboard');
        Route::get('/player/requests', PlayerRequestsController::class)->name('player.requests');
        Route::get('/player/squads', [PlayerSquadController::class, 'index'])->name('player.squads.index');
        Route::get('/player/teams', [PlayerSquadController::class, 'teams'])->name('player.teams.index');
        Route::get('/player/players/search', PlayerSearchController::class)->name('player.players.search');
        Route::post('/player/squads/presets', [PlayerSquadController::class, 'storePreset'])->name('player.squads.presets.store');
        Route::put('/player/squads/presets/{preset}', [PlayerSquadController::class, 'updatePreset'])->name('player.squads.presets.update');
        Route::delete('/player/squads/presets/{preset}', [PlayerSquadController::class, 'destroyPreset'])->name('player.squads.presets.destroy');
        Route::post('/player/squads/claim', [PlayerSquadController::class, 'claimSlot'])->name('player.squads.claim');
        Route::post('/player/squads/teams/{team}/players/{player}/claim-token', [PlayerSquadController::class, 'generateClaimToken'])->name('player.squads.claim-token');
        Route::get('/player/scrims', [PlayerScrimController::class, 'index'])->name('player.scrims.index');
        Route::post('/player/scrims/book', [PlayerScrimController::class, 'book'])->name('player.scrims.book');
        Route::post('/player/scrims/bookings/{booking}/cancel', [PlayerScrimController::class, 'cancel'])->name('player.scrims.cancel')->whereNumber('booking');
        Route::get('/player/matches', PlayerMatchesController::class)->name('player.matches');
        Route::get('/player/calendar', PlayerCalendarController::class)->name('player.calendar');
        Route::post('/player/matches/submissions', [PlayerMatchProofController::class, 'store'])->name('player.matches.submissions.store');
        Route::post('/player/tournaments/check-in', PlayerCheckInController::class)->name('player.tournaments.check-in');
        Route::get('/player/stats', [PlayerStatsController::class, 'index'])->name('player.stats');
        Route::post('/player/game-profiles', [PlayerStatsController::class, 'upsertGameProfile'])->name('player.game-profiles.upsert');
        Route::delete('/player/game-profiles/{gameProfile}', [PlayerStatsController::class, 'destroyGameProfile'])->name('player.game-profiles.destroy');
        Route::get('/player/notifications', [PlayerNotificationController::class, 'index'])->name('player.notifications.index');
        Route::get('/player/notifications/feed', [PlayerNotificationController::class, 'feed'])->name('player.notifications.feed');
        Route::patch('/player/notifications/{notification}/read', [PlayerNotificationController::class, 'markRead'])->name('player.notifications.read');
        Route::post('/player/notifications/read-all', [PlayerNotificationController::class, 'markAllRead'])->name('player.notifications.read-all');
        Route::post('/player/push-subscriptions', [PlayerPushSubscriptionController::class, 'store'])->name('player.push-subscriptions.store');
        Route::delete('/player/push-subscriptions', [PlayerPushSubscriptionController::class, 'destroy'])->name('player.push-subscriptions.destroy');
        Route::post('/player/push-subscriptions/test', [PlayerPushSubscriptionController::class, 'test'])->name('player.push-subscriptions.test');
        Route::get('/player/profile', [PortalProfileController::class, 'editPlayer'])->name('player.profile.edit');
        Route::put('/player/profile', [PortalProfileController::class, 'update'])->name('player.profile.update');
        Route::put('/player/profile/password', [PortalProfileController::class, 'updatePassword'])->name('player.profile.password');
    });
});
