<?php

namespace Tests\Concerns;

use App\Providers\InstallerServiceProvider;

/**
 * Puts the application into the "not installed" state of a fresh upload: the setup wizard is switched on,
 * marker and temporary key live in temp files, and there is no application key.
 */
trait EnablesInstaller
{
    /** @var array<string, string> */
    protected array $installerFiles = [];

    /**
     * @param  array<string, mixed>  $config  further configuration overrides
     */
    protected function enableInstaller(array $config = []): void
    {
        $this->installerFiles = [
            'marker' => sys_get_temp_dir().'/fmm-marker-'.uniqid().'.json',
            'key' => sys_get_temp_dir().'/fmm-key-'.uniqid(),
            'config' => sys_get_temp_dir().'/fmm-config-'.uniqid().'.php',
        ];

        config(array_merge([
            'installer.enabled' => true,
            'installer.marker' => $this->installerFiles['marker'],
            'installer.key_path' => $this->installerFiles['key'],
            'installer.config_path' => $this->installerFiles['config'],
            'app.key' => '',
        ], $config));

        // The application has booted before the test changed the configuration: run the provider like a real boot would
        (new InstallerServiceProvider($this->app))->register();
    }

    protected function cleanUpInstaller(): void
    {
        foreach ($this->installerFiles as $file) {
            @unlink($file);
        }
    }
}
