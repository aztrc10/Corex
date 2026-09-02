<?php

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
