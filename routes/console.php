<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Keep the audit log for the configured retention period only (config/audit.php)
Schedule::command('audit:prune')->dailyAt('03:30')->withoutOverlapping();
