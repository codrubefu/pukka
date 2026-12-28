<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Remove expired Sanctum tokens once a day (run the scheduler: php artisan schedule:run).
Schedule::command('sanctum:prune-expired --hours=24')->daily();

// Remove API call logs older than API_LOG_DAYS days.
Schedule::command('api-logs:prune')->daily();

// Send the queued order emails. Each run stops when the queue is empty, so no separate worker service is needed.
Schedule::command('queue:work --stop-when-empty --max-time=50')->everyMinute()->withoutOverlapping(10);
