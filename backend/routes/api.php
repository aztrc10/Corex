<?php

use App\Http\Controllers\api\AdminPatternController;
use App\Http\Controllers\api\AdminProblemController;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\DashboardController;
use App\Http\Controllers\api\ReportController;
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

// === User Zone ===
Route::middleware(['auth:sanctum', 'throttle:api-private'])->group(function () {
    Route::post('/reports', [ReportController::class, 'store']);
});

// === Admin Zone ===
Route::middleware(['auth:sanctum', 'throttle:api-private', 'role:admin'])->prefix('/admin')->group(function () {
    Route::get('/overview', [DashboardController::class, 'adminOverview']);

    Route::get('/patterns', [AdminPatternController::class, 'index']);
    Route::post('/patterns', [AdminPatternController::class, 'store']);
    Route::get('/patterns/{pattern}', [AdminPatternController::class, 'show']);
    Route::patch('/patterns/{pattern}', [AdminPatternController::class, 'update']);
    Route::delete('/patterns/{pattern}', [AdminPatternController::class, 'destroy']);

    Route::get('/patterns/{pattern}/problems', [AdminProblemController::class, 'index']);
    Route::post('/patterns/{pattern}/problems', [AdminProblemController::class, 'store']);
    Route::get('/problems/{problem}', [AdminProblemController::class, 'show']);
    Route::patch('/problems/{problem}', [AdminProblemController::class, 'update']);
    Route::delete('/problems/{problem}', [AdminProblemController::class, 'destroy']);
});
