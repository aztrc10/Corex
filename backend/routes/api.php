<?php

use App\Http\Controllers\api\AdminOverviewController;
use App\Http\Controllers\api\AdminPatternController;
use App\Http\Controllers\api\AdminPrerequisiteController;
use App\Http\Controllers\api\AdminProblemCandidateController;
use App\Http\Controllers\api\AdminProblemController;
use App\Http\Controllers\api\AuthController;
use App\Http\Controllers\api\EmailVerificationController;
use App\Http\Controllers\api\PasswordController;
use App\Http\Controllers\api\PasswordResetController;
use App\Http\Controllers\api\ReportController;
use App\Http\Controllers\api\RoadmapController;
use App\Http\Controllers\api\UserOnboardingController;
use App\Http\Controllers\api\UserOverviewController;
use App\Http\Controllers\api\UserPatternController;
use App\Http\Controllers\api\UserPracticeController;
use App\Http\Controllers\api\UserProblemController;
use App\Http\Controllers\api\UserReviewQueueController;
use App\Http\Controllers\api\UserScheduleController;
use Illuminate\Support\Facades\Route;

Route::prefix('/auth')->group(function () {
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:auth-register');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:auth-login');

    Route::get('/email/verify/{id}/{hash}', [EmailVerificationController::class, 'verify'])
        ->middleware(['throttle:api-public', 'signed:relative'])
        ->name('verification.verify');

    Route::post('/email/verification-notification', [EmailVerificationController::class, 'resend'])
        ->middleware('throttle:auth-mail');

    Route::post('/forgot-password', [PasswordResetController::class, 'forgot'])->middleware('throttle:auth-mail');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->middleware('throttle:auth-reset');

    Route::middleware(['auth:sanctum', 'throttle:api-private'])->group(function () {
        Route::post('/logout', [AuthController::class, 'logout']);
        Route::get('/me', [AuthController::class, 'me'])->middleware('role:user,admin');
        Route::put('/password', [PasswordController::class, 'update'])->middleware(['role:user,admin', 'throttle:auth-password']);
    });
});

// === User Zone ===
Route::middleware(['auth:sanctum', 'throttle:api-private', 'role:user'])->prefix('/user')->group(function () {
    Route::get('/overview', [UserOverviewController::class, 'userOverview']);

    Route::get('/reports', [ReportController::class, 'index']);
    Route::get('/reports/{report}', [ReportController::class, 'show'])->whereNumber('report');
    Route::post('/reports', [ReportController::class, 'store']);

    Route::get('/roadmap', [RoadmapController::class, 'index']);

    Route::get('/schedule', [UserScheduleController::class, 'index']);

    Route::get('/review-queue', [UserReviewQueueController::class, 'index']);

    Route::get('/patterns', [UserPatternController::class, 'index']);
    Route::get('/patterns/{pattern}', [UserPatternController::class, 'show']);
    Route::get('/patterns/{pattern}/progress', [UserPatternController::class, 'progress']);

    Route::get('/problems', [UserProblemController::class, 'index']);
    Route::get('/problems/lookup', [UserProblemController::class, 'lookup']);
    Route::get('/problems/{problem}', [UserProblemController::class, 'show']);

    Route::post('/onboarding/complete', [UserOnboardingController::class, 'complete']);
    Route::put('/practice', [UserPracticeController::class, 'update']);
});

// === Admin Zone ===
Route::middleware(['auth:sanctum', 'throttle:api-private', 'role:admin'])->prefix('/admin')->group(function () {
    Route::get('/overview', [AdminOverviewController::class, 'adminOverview']);

    Route::get('/patterns', [AdminPatternController::class, 'index']);
    Route::post('/patterns', [AdminPatternController::class, 'store']);
    Route::get('/patterns/{pattern}', [AdminPatternController::class, 'show']);
    Route::patch('/patterns/{pattern}', [AdminPatternController::class, 'update']);
    Route::delete('/patterns/{pattern}', [AdminPatternController::class, 'destroy']);

    Route::get('/problems', [AdminProblemController::class, 'index']);
    Route::post('/problems', [AdminProblemController::class, 'store']);
    Route::get('/problems/{problem}', [AdminProblemController::class, 'show']);
    Route::patch('/problems/{problem}', [AdminProblemController::class, 'update']);
    Route::delete('/problems/{problem}', [AdminProblemController::class, 'destroy']);

    Route::get('/problem-candidates', [AdminProblemCandidateController::class, 'index']);
    Route::post('/problem-candidates/{candidate}/approve', [AdminProblemCandidateController::class, 'approve'])->whereNumber('candidate');
    Route::post('/problem-candidates/{candidate}/reject', [AdminProblemCandidateController::class, 'reject'])->whereNumber('candidate');

    Route::get('/patterns/{pattern}/prerequisites', [AdminPrerequisiteController::class, 'index']);
    Route::post('/patterns/{pattern}/prerequisites', [AdminPrerequisiteController::class, 'store']);
    // An edge is addressed by both ends: a missing pattern or an unlinked prerequisite is the same 404.
    Route::scopeBindings()
        ->missing(fn () => abort(404, 'El prerequisito solicitado no existe.'))
        ->group(function () {
            Route::patch('/patterns/{pattern}/prerequisites/{prerequisite}', [AdminPrerequisiteController::class, 'update']);
            Route::delete('/patterns/{pattern}/prerequisites/{prerequisite}', [AdminPrerequisiteController::class, 'destroy']);
        });
});
