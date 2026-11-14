<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Audit log retention
    |--------------------------------------------------------------------------
    |
    | Audit log entries older than this many months are deleted by the daily
    | `audit:prune` command. The log contains IP addresses and email addresses
    | (personal data), so it must not be kept indefinitely. Default: 2 years.
    |
    */

    'retention_months' => (int) env('AUDIT_RETENTION_MONTHS', 24),

];
