<?php

use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\FaqController;
use App\Http\Controllers\Api\Admin\GameStatsController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WebsiteSettingController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\Game\GameHistoryController;
use App\Http\Controllers\Api\Game\GameMatchController;
use App\Http\Controllers\Api\Game\LeaderboardController;
use App\Http\Controllers\Api\Game\GameOverviewController;
use App\Http\Controllers\Api\Game\GamePresenceController;
use App\Http\Controllers\Api\Game\GameRoomController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PublicSiteController;
use App\Http\Controllers\Api\UtilityController;
use App\Services\WebsiteSettingService;
use Illuminate\Support\Facades\Route;

Route::pattern('room', '[A-Za-z0-9]{6}');

// Publik (guest)
Route::get('/public/site', PublicSiteController::class)->middleware('throttle:120,1');

Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login']);
Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])->middleware('throttle:5,1');
Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:10,1');

// Wajib login dan akun aktif
Route::middleware(['auth', 'active'])->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);

    // Token CSRF segar untuk otorisasi channel WebSocket oleh Echo.
    Route::get('/csrf-token', [UtilityController::class, 'csrfToken']);

    Route::prefix('account')->group(function () {
        Route::put('/profile', [AccountController::class, 'updateProfile']);
        Route::put('/password', [AccountController::class, 'updatePassword']);
        Route::post('/avatar', [AccountController::class, 'updateAvatar']);
        Route::delete('/avatar', [AccountController::class, 'deleteAvatar']);
    });

    // Khusus pemain: game dan room multiplayer
    Route::middleware('role:user')->prefix('game')->group(function () {
        Route::get('/overview', GameOverviewController::class);
        Route::get('/history', GameHistoryController::class)->middleware('throttle:60,1');
        Route::get('/leaderboard', LeaderboardController::class)->middleware('throttle:60,1');

        Route::post('/rooms', [GameRoomController::class, 'store'])->middleware('throttle:20,1');
        Route::post('/rooms/lookup', [GameRoomController::class, 'lookup'])->middleware('throttle:30,1');
        Route::post('/rooms/join', [GameRoomController::class, 'join'])->middleware('throttle:30,1');

        Route::middleware('throttle:240,1')->group(function () {
            Route::get('/rooms/{room}/match', [GameMatchController::class, 'show']);
            Route::post('/rooms/{room}/start', [GameMatchController::class, 'start']);
            Route::post('/rooms/{room}/answer', [GameMatchController::class, 'answer']);
            Route::post('/rooms/{room}/heartbeat', [GamePresenceController::class, 'heartbeat']);
        });

        Route::middleware('throttle:120,1')->group(function () {
            Route::get('/rooms/{room}', [GameRoomController::class, 'show']);
            Route::post('/rooms/{room}/ready', [GameRoomController::class, 'ready']);
            Route::post('/rooms/{room}/leave', [GameRoomController::class, 'leave']);
            Route::delete('/rooms/{room}', [GameRoomController::class, 'cancel']);
        });
    });

    // Khusus Super Admin
    Route::middleware(['role:super_admin', 'throttle:120,1'])->prefix('admin')->group(function () {
        Route::get('/ping', [UtilityController::class, 'ping']);
        Route::get('/dashboard', DashboardController::class);
        Route::get('/game-stats', GameStatsController::class);

        Route::get('/users', [UserController::class, 'index']);
        Route::get('/users/{user}', [UserController::class, 'show']);
        Route::patch('/users/{user}/status', [UserController::class, 'updateStatus']);

        Route::get('/website-settings', [WebsiteSettingController::class, 'show']);
        Route::put('/website-settings', [WebsiteSettingController::class, 'update']);
        Route::post('/website-settings/images/{key}', [WebsiteSettingController::class, 'uploadImage'])
            ->whereIn('key', WebsiteSettingService::IMAGE_KEYS);
        Route::delete('/website-settings/images/{key}', [WebsiteSettingController::class, 'deleteImage'])
            ->whereIn('key', WebsiteSettingService::IMAGE_KEYS);

        Route::get('/faqs', [FaqController::class, 'index']);
        Route::post('/faqs', [FaqController::class, 'store']);
        Route::put('/faqs/reorder', [FaqController::class, 'reorder']);
        Route::put('/faqs/{faq}', [FaqController::class, 'update']);
        Route::delete('/faqs/{faq}', [FaqController::class, 'destroy']);
    });
});