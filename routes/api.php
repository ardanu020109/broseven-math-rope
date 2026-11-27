<?php

use App\Http\Controllers\Api\Admin\DashboardController;
use App\Http\Controllers\Api\Admin\FaqController;
use App\Http\Controllers\Api\Admin\UserController;
use App\Http\Controllers\Api\Admin\WebsiteSettingController;
use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordResetController;
use App\Http\Controllers\Api\PublicSiteController;
use App\Services\WebsiteSettingService;
use Illuminate\Support\Facades\Route;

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

    Route::prefix('account')->group(function () {
        Route::put('/profile', [AccountController::class, 'updateProfile']);
        Route::put('/password', [AccountController::class, 'updatePassword']);
        Route::post('/avatar', [AccountController::class, 'updateAvatar']);
        Route::delete('/avatar', [AccountController::class, 'deleteAvatar']);
    });

    // Khusus pemain: game dan room multiplayer
    Route::middleware('role:user')->prefix('game')->group(function () {
        Route::get('/overview', \App\Http\Controllers\Api\Game\GameOverviewController::class);

        Route::post('/rooms', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'store'])->middleware('throttle:20,1');
        Route::post('/rooms/lookup', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'lookup'])->middleware('throttle:30,1');
        Route::post('/rooms/join', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'join'])->middleware('throttle:30,1');

        Route::middleware('throttle:240,1')->group(function () {
            Route::get('/rooms/{room}/match', [\App\Http\Controllers\Api\Game\GameMatchController::class, 'show'])->where('room', '[A-Za-z0-9]{6}');
            Route::post('/rooms/{room}/start', [\App\Http\Controllers\Api\Game\GameMatchController::class, 'start'])->where('room', '[A-Za-z0-9]{6}');
            Route::post('/rooms/{room}/answer', [\App\Http\Controllers\Api\Game\GameMatchController::class, 'answer'])->where('room', '[A-Za-z0-9]{6}');
        });

        Route::middleware('throttle:120,1')->group(function () {
            Route::get('/rooms/{room}', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'show'])->where('room', '[A-Za-z0-9]{6}');
            Route::post('/rooms/{room}/ready', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'ready'])->where('room', '[A-Za-z0-9]{6}');
            Route::post('/rooms/{room}/leave', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'leave'])->where('room', '[A-Za-z0-9]{6}');
            Route::delete('/rooms/{room}', [\App\Http\Controllers\Api\Game\GameRoomController::class, 'cancel'])->where('room', '[A-Za-z0-9]{6}');
        });
    });
    // Khusus Super Admin
    Route::middleware(['role:super_admin', 'throttle:120,1'])->prefix('admin')->group(function () {
        Route::get('/ping', fn () => response()->json(['message' => 'pong']));
        Route::get('/dashboard', DashboardController::class);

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