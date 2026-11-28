<?php

namespace App\Providers;

use App\Support\Installation;
use Illuminate\Support\ServiceProvider;

/**
 * Prepares the application for the setup wizard: as long as the installation is not finished there is no database
 * and no configuration, so sessions and cache use files and a temporary application key is used.
 */
class InstallerServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Decided here, before the session and cache managers are resolved
        if (Installation::isInstalled()) {
            return;
        }

        config([
            'session.driver' => 'file',
            'cache.default' => 'file',
        ]);

        if (blank(config('app.key'))) {
            config(['app.key' => Installation::installerKey()]);
        }
    }
}
