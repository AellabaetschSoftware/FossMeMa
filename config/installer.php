<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Setup wizard
    |--------------------------------------------------------------------------
    |
    | While the marker file is missing the application is "not installed" and
    | every request leads to the setup wizard (/install). Tests and development
    | setups switch the wizard off with INSTALLER_ENABLED=false.
    |
    */

    'enabled' => (bool) env('INSTALLER_ENABLED', true),

    // Written by the wizard as its last step, kept up to date by updates
    'marker' => storage_path('app/install.json'),

    // PHP file with the settings the wizard collected (see App\Support\LocalConfig)
    'config_path' => storage_path('app/config.php'),

    // The wizard sets up MySQL/MariaDB; tests switch this to sqlite
    'database_driver' => 'mysql',

    // Temporary application key while there is no configuration yet
    'key_path' => storage_path('app/installer.key'),

];
