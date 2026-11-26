<?php

use App\Http\Controllers\Api\AccountController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PasswordResetController;
use Illuminate\Support\Facades\Route;

// Publik (guest)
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
    Route::middleware('role:super_admin')->prefix('admin')->group(function () {
        // Sementara, untuk menguji middleware. Diganti endpoint admin sungguhan di Fase 5.
        Route::get('/ping', fn () => response()->json(['message' => 'pong']));
    });
});