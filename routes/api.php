<?php

use App\Http\Controllers\Api\AuthController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes - Multi-Device Authentication & Device Management
|--------------------------------------------------------------------------
*/

// Public Authentication endpoints
Route::prefix('auth')->group(function () {
    Route::post('/login', [AuthController::class, 'login']);
    Route::post('/refresh', [AuthController::class, 'refresh']);
});

// Aliases cho các client gọi trực tiếp /api/login & /api/refresh-token
Route::post('/login', [AuthController::class, 'login']);
Route::post('/refresh-token', [AuthController::class, 'refresh']);

// Protected endpoints (Xác thực qua Bearer Access Token của từng thiết bị)
Route::middleware('auth.device')->group(function () {
    Route::prefix('auth')->group(function () {
        Route::get('/me', [AuthController::class, 'me']);
        Route::get('/devices', [AuthController::class, 'devices']);
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::post('/logout-other-devices', [AuthController::class, 'logoutOtherDevices']);
        Route::delete('/devices/{deviceId}', [AuthController::class, 'revokeDevice']);
    });

    // Các route alias tiện ích
    Route::get('/user', [AuthController::class, 'me']);
    Route::get('/devices', [AuthController::class, 'devices']);
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::delete('/devices/{deviceId}', [AuthController::class, 'revokeDevice']);
});
