<?php

use App\Http\Controllers\ClipController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\ScheduleController;
use App\Http\Controllers\SocialAccountController;
use App\Http\Controllers\VideoController;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return redirect()->route('dashboard');
});

Route::middleware(['auth', 'verified'])->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');
    Route::get('/logs', [DashboardController::class, 'logs'])->name('logs');

    // Videos
    Route::resource('videos', VideoController::class);
    Route::post('/videos/{video}/retry', [VideoController::class, 'retry'])->name('videos.retry');

    // Clips
    Route::resource('clips', ClipController::class)->except(['create', 'store']);
    Route::post('/clips/{clip}/rerender', [ClipController::class, 'rerender'])->name('clips.rerender');
    Route::get('/clips/{clip}/schedule', [ClipController::class, 'scheduleForm'])->name('clips.schedule');
    Route::post('/clips/{clip}/schedule', [ClipController::class, 'scheduleStore'])->name('clips.schedule.store');

    // Schedules
    Route::resource('schedules', ScheduleController::class)->only(['index', 'destroy']);
    Route::post('/schedules/{schedule}/dispatch', [ScheduleController::class, 'dispatchNow'])->name('schedules.dispatch');

    // Social Accounts
    Route::resource('accounts', SocialAccountController::class)->except(['edit', 'update', 'show']);
    Route::post('/accounts/{account}/toggle', [SocialAccountController::class, 'toggle'])->name('accounts.toggle');

    // OAuth callbacks
    Route::get('/oauth/youtube', [OAuthController::class, 'youtubeRedirect'])->name('oauth.youtube');
    Route::get('/oauth/youtube/callback', [OAuthController::class, 'youtubeCallback'])->name('oauth.youtube.callback');
    Route::get('/oauth/facebook', [OAuthController::class, 'facebookRedirect'])->name('oauth.facebook');
    Route::get('/oauth/facebook/callback', [OAuthController::class, 'facebookCallback'])->name('oauth.facebook.callback');

    // Profile (from Breeze)
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

require __DIR__ . '/auth.php';
