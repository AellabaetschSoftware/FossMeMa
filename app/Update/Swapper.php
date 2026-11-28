<?php

namespace App\Update;

/**
 * Replaces the code of the application by renaming whole directories (instant, no half-copied files).
 * The previous code is kept in a "previous" directory so a failure can be undone.
 *
 * Not touched: storage (configuration, marker, logs, uploads), .htaccess (hosts put their PHP settings
 * there) and every file of the hosting that is not part of the release.
 */
class Swapper
{
    public const DIRECTORIES = ['app', 'bootstrap', 'config', 'database', 'lang', 'public', 'resources', 'routes', 'vendor'];

    public const FILES = ['artisan', 'composer.json', 'composer.lock', 'LICENSE', 'VERSION', 'manifest.json', 'manifest.sig'];

    /** Top-level names a release package may contain */
    public const ALLOWED_TOP = [...self::DIRECTORIES, ...self::FILES, 'storage', '.htaccess', 'INSTALL.md'];

    /**
     * @throws UpdateException when a part cannot be moved; everything already moved is put back first
     */
    public function apply(string $root, string $staging, string $previous): void
    {
        $this->removeTree($previous);
        mkdir($previous, 0755, true);

        $done = [];

        try {
            foreach ([...self::DIRECTORIES, ...self::FILES] as $part) {
                $new = $staging.'/'.$part;

                if (! file_exists($new)) {
                    throw new UpdateException("Das Paket enthält „{$part}“ nicht.");
                }

                $old = $root.'/'.$part;

                if (file_exists($old) && ! @rename($old, $previous.'/'.$part)) {
                    throw new UpdateException("„{$part}“ konnte nicht verschoben werden (Schreibrechte im Anwendungsordner?).");
                }

                $done[] = $part;

                if (! @rename($new, $old)) {
                    throw new UpdateException("„{$part}“ konnte nicht ersetzt werden.");
                }
            }
        } catch (UpdateException $e) {
            $this->restore($root, $previous, $done);

            throw $e;
        }
    }

    /**
     * Puts the previous code back (used when the finishing step fails).
     */
    public function rollback(string $root, string $previous): void
    {
        $this->restore($root, $previous, [...self::DIRECTORIES, ...self::FILES]);
    }

    /**
     * @param  array<int, string>  $parts
     */
    private function restore(string $root, string $previous, array $parts): void
    {
        foreach (array_reverse($parts) as $part) {
            if (! file_exists($previous.'/'.$part)) {
                continue;
            }

            $this->removeTree($root.'/'.$part);
            @rename($previous.'/'.$part, $root.'/'.$part);
        }
    }

    public function removeTree(string $path): void
    {
        if (is_link($path) || is_file($path)) {
            @unlink($path);

            return;
        }

        if (! is_dir($path)) {
            return;
        }

        foreach (scandir($path) ?: [] as $entry) {
            if ($entry !== '.' && $entry !== '..') {
                $this->removeTree($path.'/'.$entry);
            }
        }

        @rmdir($path);
    }
}
