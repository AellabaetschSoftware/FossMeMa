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

    public const FILES = ['artisan', 'composer.json', 'composer.lock', 'LICENSE', 'VERSION', 'THIRD-PARTY.json', 'manifest.json', 'manifest.sig'];

    /** The script that runs while the update does; see swapPublic() */
    public const ENTRY_POINT = 'index.php';

    /** Top-level names a release package may contain */
    public const ALLOWED_TOP = [...self::DIRECTORIES, ...self::FILES, 'storage', '.htaccess', 'INSTALL.md'];

    /**
     * @throws UpdateException when a part cannot be moved; everything already moved is put back first
     */
    public function apply(string $root, string $staging, string $previous): void
    {
        if (! is_file($staging.'/public/'.self::ENTRY_POINT)) {
            throw new UpdateException('Das Paket enthält „public/'.self::ENTRY_POINT.'“ nicht.');
        }

        $this->removeTree($previous);
        mkdir($previous, 0755, true);

        $done = [];

        // Step out of public/ (the web server's working directory), which some systems refuse to rename
        $workingDirectory = getcwd();
        @chdir($root);

        try {
            foreach ([...self::DIRECTORIES, ...self::FILES] as $part) {
                $new = $staging.'/'.$part;

                if (! file_exists($new)) {
                    throw new UpdateException("Das Paket enthält „{$part}“ nicht.");
                }

                $old = $root.'/'.$part;

                if ($part === 'public') {
                    // Marked as done first, so a failure halfway is undone too
                    $done[] = $part;
                    $this->swapPublic($root, $staging, $previous);

                    continue;
                }

                if (file_exists($old) && ! $this->move($old, $previous.'/'.$part)) {
                    throw new UpdateException("„{$part}“ konnte nicht verschoben werden (Schreibrechte im Anwendungsordner? Auf Windows: ist der Ordner in einem anderen Programm geöffnet?).".$this->lastError());
                }

                $done[] = $part;

                if (! $this->move($new, $old)) {
                    throw new UpdateException("„{$part}“ konnte nicht ersetzt werden.".$this->lastError());
                }
            }
        } catch (UpdateException $e) {
            $this->restore($root, $previous, $done);

            throw $e;
        } finally {
            if ($workingDirectory !== false) {
                @chdir($workingDirectory);
            }
        }
    }

    /**
     * public/ is never renamed as a whole: the request runs its index.php, and Windows keeps the running script
     * open, which makes renaming the directory fail with "Zugriff verweigert". Its entries are swapped one by one
     * instead; files of the hosting that are not part of the release (and the "storage" link) stay where they are.
     * index.php is replaced last, and not at all when it is identical.
     */
    private function swapPublic(string $root, string $staging, string $previous): void
    {
        $new = $staging.'/public';
        $old = $root.'/public';
        $kept = $previous.'/public';

        if (! is_dir($old) && ! mkdir($old, 0755, true)) {
            throw new UpdateException('Der Ordner „public“ konnte nicht angelegt werden.'.$this->lastError());
        }

        mkdir($kept, 0755, true);

        foreach (scandir($new) ?: [] as $entry) {
            if ($entry === '.' || $entry === '..' || $entry === self::ENTRY_POINT) {
                continue;
            }

            if (file_exists($old.'/'.$entry) && ! $this->move($old.'/'.$entry, $kept.'/'.$entry)) {
                throw new UpdateException("„public/{$entry}“ konnte nicht verschoben werden (Schreibrechte im Anwendungsordner? Auf Windows: ist die Datei in einem anderen Programm geöffnet?).".$this->lastError());
            }

            if (! $this->move($new.'/'.$entry, $old.'/'.$entry)) {
                throw new UpdateException("„public/{$entry}“ konnte nicht ersetzt werden.".$this->lastError());
            }
        }

        $entryPoint = $old.'/'.self::ENTRY_POINT;

        if (is_file($entryPoint) && file_get_contents($entryPoint) === file_get_contents($new.'/'.self::ENTRY_POINT)) {
            return;
        }

        if ((is_file($entryPoint) && ! @copy($entryPoint, $kept.'/'.self::ENTRY_POINT))
            || ! @copy($new.'/'.self::ENTRY_POINT, $entryPoint)) {
            throw new UpdateException('„public/'.self::ENTRY_POINT.'“ konnte nicht ersetzt werden.'.$this->lastError());
        }
    }

    /**
     * Counterpart of swapPublic(): the entries and the index.php of the previous version go back.
     */
    private function restorePublic(string $root, string $previous): void
    {
        $kept = $previous.'/public';

        foreach (is_dir($kept) ? (scandir($kept) ?: []) : [] as $entry) {
            if ($entry === '.' || $entry === '..') {
                continue;
            }

            if ($entry === self::ENTRY_POINT) {
                @copy($kept.'/'.$entry, $root.'/public/'.$entry);

                continue;
            }

            $this->removeTree($root.'/public/'.$entry);
            $this->move($kept.'/'.$entry, $root.'/public/'.$entry);
        }
    }

    /**
     * Rename with a few retries: on Windows a virus scanner or indexer may hold a file for a moment.
     */
    private function move(string $from, string $to): bool
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            if (@rename($from, $to)) {
                return true;
            }

            usleep(200_000);
        }

        return false;
    }

    private function lastError(): string
    {
        $message = error_get_last()['message'] ?? '';

        return $message === '' ? '' : ' Technische Meldung: '.$message;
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
            if ($part === 'public') {
                $this->restorePublic($root, $previous);

                continue;
            }

            if (! file_exists($previous.'/'.$part)) {
                continue;
            }

            $this->removeTree($root.'/'.$part);
            $this->move($previous.'/'.$part, $root.'/'.$part);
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
