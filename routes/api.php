<?php

declare(strict_types=1);

use App\Http\Controllers\Api\DeleteAccountController;
use App\Http\Controllers\Api\ErrorLogController;
use App\Http\Controllers\Api\ForgotPasswordController;
use App\Http\Controllers\Api\GoogleLoginController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\LogoutController;
use App\Http\Controllers\Api\ProfileController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\ResendEmailOtpController;
use App\Http\Controllers\Api\ResetPasswordController;
use App\Http\Controllers\Api\SupportContactController;
use App\Http\Controllers\Api\TemplateController;
use App\Http\Controllers\Api\VerifyEmailOtpController;
use App\Http\Controllers\Api\VerifyForgotPasswordOtpController;
use App\Http\Controllers\Api\WebHandoffController;
use App\Http\Controllers\GameController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {

    // Remote App Error Logging
    Route::post('/log-error', ErrorLogController::class);

    // Support / Contact form
    Route::middleware('throttle:10,1')->post('/support/contact', SupportContactController::class);

    // Asset proxy
    Route::get('/template_assets/{path}', [TemplateController::class, 'serveAsset'])->where('path', '.*');

    // Template Management — API Key protected
    Route::middleware('api_key')->group(function (): void {
        Route::get('/templates',                    [TemplateController::class, 'index']);
        Route::get('/templates/{id}',               [TemplateController::class, 'show']);
        Route::post('/templates',                   [TemplateController::class, 'store']);
        Route::put('/templates/{id}',               [TemplateController::class, 'update']);
        Route::delete('/templates/{id}',            [TemplateController::class, 'destroy']);
        Route::post('/templates/{id}/duplicate',    [TemplateController::class, 'duplicate']);
        Route::patch('/templates/{id}/rename',      [TemplateController::class, 'rename']);
    });

    // Master Data
    Route::apiResource('games', GameController::class);

    // Authenticated shared routes
    Route::middleware(['auth:sanctum', 'update_activity'])->group(function (): void {
        Route::get('/profile',  [ProfileController::class, 'show']);
        Route::put('/profile',  [ProfileController::class, 'update']);
        Route::post('/profile/password', [ProfileController::class, 'updatePassword']);
        Route::post('/auth/web-handoff', WebHandoffController::class)->middleware('throttle:20,1');
        Route::post('/logout',  LogoutController::class);

        // Account deletion (OTP-confirmed)
        Route::post('/account/delete/send-otp', [DeleteAccountController::class, 'sendOtp']);
        Route::post('/account/delete/confirm',  [DeleteAccountController::class, 'confirm']);
    });

    // Public auth routes
    Route::middleware('throttle:login')->post('/login', LoginController::class);
    Route::middleware('throttle:login')->post('/auth/google', GoogleLoginController::class);
    Route::middleware('throttle:register')->post('/register', RegisterController::class);

    Route::middleware('throttle:otp')->group(function (): void {
        Route::post('/verify-email-otp',           VerifyEmailOtpController::class);
        Route::post('/resend-email-otp',           ResendEmailOtpController::class);
        Route::post('/forgot-password',            ForgotPasswordController::class);
        Route::post('/verify-forgot-password-otp', VerifyForgotPasswordOtpController::class);
        Route::post('/reset-password',             ResetPasswordController::class);
    });

    require __DIR__ . '/organizer.php';
    require __DIR__ . '/player.php';
});
