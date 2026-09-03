<?php

use App\Http\Controllers\api\AuthController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;

Route::middleware('throttle:api-public')->group(function (): void {
    Route::get('/ping', function (): array {
        return [
            'ok' => true,
            'service' => config('app.name'),
            'db' => DB::connection()->getPdo() ? 'up' : 'down',
            'timestamp' => now()->toIso8601String(),
        ];
    });
});

Route::prefix('/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');

    Route::middleware(['auth:sanctum', 'throttle:api-private'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me']);
    });
});
