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