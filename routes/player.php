<?php

declare(strict_types=1);

use Illuminate\Support\Facades\Route;

Route::middleware(['auth:sanctum', 'update_activity', 'role:Player'])->group(function (): void {
    Route::prefix('player')->group(function (): void {
        // Tournaments
        Route::post('tournaments', [\App\Http\Controllers\Api\Player\PlayerTournamentController::class, 'index']);
        Route::post('tournaments/show', [\App\Http\Controllers\Api\Player\PlayerTournamentController::class, 'show']);
        Route::post('tournaments/join', [\App\Http\Controllers\Api\Player\PlayerTournamentController::class, 'join']);
        Route::post('tournaments/leave', [\App\Http\Controllers\Api\Player\PlayerTournamentController::class, 'leave']);
        Route::post('tournaments/participated', [\App\Http\Controllers\Api\Player\PlayerTournamentController::class, 'participated']);
    });
});
