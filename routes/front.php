<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\PortalAuthController;
use App\Http\Controllers\PricingController;
use Illuminate\Support\Facades\Route;

// Guest-only
Route::middleware('guest')->group(function () {
    Route::get('/portal/login',     [PortalAuthController::class, 'loginForm'])->name('portal.login');
    Route::post('/portal/login',    [PortalAuthController::class, 'login']);
    Route::get('/portal/register',  [PortalAuthController::class, 'registerForm'])->name('portal.register');
    Route::post('/portal/register', [PortalAuthController::class, 'register']);
});

// Public pages
Route::get('/', fn() => \Inertia\Inertia::render('Welcome'))->name('home');
Route::get('/privacy-policy', fn() => \Inertia\Inertia::render('PrivacyPolicy'))->name('privacy-policy');
Route::get('/faq', fn() => \Inertia\Inertia::render('FAQ'))->name('faq');
Route::get('/pricing', PricingController::class)->name('pricing');
Route::get('/download-beta', fn() => \Inertia\Inertia::render('DownloadBeta'))->name('download-beta');
Route::get('/contact', [ContactController::class, 'index'])->name('contact');
Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');

// Authenticated portal dashboards
Route::middleware('auth')->group(function () {
    Route::middleware('role:Organizer')->get('/organizer/dashboard', function () {
        return \Inertia\Inertia::render('Organizer/Dashboard');
    })->name('organizer.dashboard');

    Route::middleware('role:Player')->get('/player/dashboard', function () {
        return \Inertia\Inertia::render('Player/Dashboard');
    })->name('player.dashboard');
});
