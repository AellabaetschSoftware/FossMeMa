<?php

namespace App\Support;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * Cleans the audit log at most once a day without a cron job: called on login. With a cron job the scheduler does
 * the same work and this is a harmless second chance.
 */
class DailyAuditPrune
{
    public const CACHE_KEY = 'audit-prune-last-run';

    public static function run(): void
    {
        try {
            if (! Cache::add(self::CACHE_KEY, now()->toIso8601String(), now()->addDay())) {
                return;
            }

            Artisan::call('audit:prune');
        } catch (Throwable $e) {
            // The login must never fail because of housekeeping
            report($e);
        }
    }
}
