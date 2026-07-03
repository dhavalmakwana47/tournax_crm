<?php

declare(strict_types=1);

use App\Http\Controllers\GameController;
use App\Http\Controllers\Api\LoginController;
use App\Http\Controllers\Api\RegisterController;
use App\Http\Controllers\Api\ResendEmailOtpController;
use App\Http\Controllers\Api\VerifyEmailOtpController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {

    // Master Data
    Route::apiResource('games', GameController::class);

    // Auth — public, rate limited
    Route::middleware('throttle:login')->post('/login', LoginController::class);
    Route::middleware('throttle:register')->post('/register', RegisterController::class);
    Route::middleware('throttle:otp')->group(function (): void {
        Route::post('/verify-email-otp', VerifyEmailOtpController::class);
        Route::post('/resend-email-otp', ResendEmailOtpController::class);
    });

});
