<?php

namespace App\Support;

use App\Models\User;
use Throwable;

/**
 * Whether the application has been set up. The setup wizard writes a marker file as its last step; the
 * marker also holds the installed version, which updates keep current.
 */
class Installation
{
    public static function isInstalled(): bool
    {
        if (! config('installer.enabled')) {
            return true;
        }

        return is_file(self::markerPath()) || self::adoptExisting();
    }

    public static function markInstalled(?string $version = null): void
    {
        $path = self::markerPath();

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, json_encode([
            'version' => $version ?? self::codeVersion(),
            'installed_at' => now()->toIso8601String(),
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * Records a new installed version (after an update), keeping the installation date.
     */
    public static function setVersion(string $version): void
    {
        $data = is_file(self::markerPath()) ? json_decode((string) file_get_contents(self::markerPath()), true) : [];
        $data = is_array($data) ? $data : [];
        $data['version'] = $version;
        $data += ['installed_at' => now()->toIso8601String()];

        file_put_contents(self::markerPath(), json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
    }

    /**
     * The installed version according to the marker (null while not installed).
     */
    public static function version(): ?string
    {
        if (! is_file(self::markerPath())) {
            return null;
        }

        $data = json_decode((string) file_get_contents(self::markerPath()), true);

        return is_array($data) && isset($data['version']) ? (string) $data['version'] : null;
    }

    /**
     * The version of the code that is on disk (file VERSION in the application root).
     */
    public static function codeVersion(): string
    {
        $file = base_path('VERSION');

        return is_file($file) ? trim((string) file_get_contents($file)) : 'dev';
    }

    /**
     * An installation that existed before the wizard (key set, database with an administrator) counts as
     * installed: the marker is written and the wizard never appears. Without a key nothing touches the database.
     */
    public static function adoptExisting(): bool
    {
        if (blank(config('app.key'))) {
            return false;
        }

        try {
            if (! User::role('admin')->exists()) {
                return false;
            }
        } catch (Throwable) {
            return false;
        }

        self::markInstalled();

        return true;
    }

    /**
     * Temporary application key for the wizard (cookie encryption needs one before any configuration exists).
     * Generated once and kept in a file; the wizard puts the same key into the configuration and deletes the file.
     */
    public static function installerKey(): string
    {
        $path = (string) config('installer.key_path');

        if (is_file($path) && filled($key = trim((string) file_get_contents($path)))) {
            return $key;
        }

        $key = 'base64:'.base64_encode(random_bytes(32));

        if (! is_dir(dirname($path))) {
            mkdir(dirname($path), 0755, true);
        }

        file_put_contents($path, $key);
        @chmod($path, 0600);

        return $key;
    }

    private static function markerPath(): string
    {
        return (string) config('installer.marker');
    }
}
