<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Expired password-reset tokens are useless; purge them daily (Laravel's recommended setup).
Schedule::command('auth:clear-resets')->daily();

// An interview already behind its user stops holding their reviews back.
Schedule::command('practice:release-interview-deadlines')->daily();
