<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Settings used to be cached with their decrypted value (e.g. the SMTP password in clear text in the
 * cache table). They are now cached as stored under a new key; this removes the old entries.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (DB::table('settings')->get(['setting_group', 'key']) as $setting) {
            Cache::forget("settings.{$setting->setting_group}.{$setting->key}");
        }
    }

    public function down(): void
    {
        // Nothing to restore: the cache is rebuilt on demand
    }
};
