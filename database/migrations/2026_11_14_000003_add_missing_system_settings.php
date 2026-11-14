<?php

use Database\Seeders\SettingsSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Add the mail, template and app_url settings to existing installations.
     * Existing values are never overwritten.
     */
    public function up(): void
    {
        (new SettingsSeeder)->run();
    }

    public function down(): void
    {
        // Settings are user data; they are intentionally kept on rollback.
    }
};
