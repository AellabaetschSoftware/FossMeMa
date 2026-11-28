<?php

namespace App\Update;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Release\Manifest;
use App\Support\Installation;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Request;
use Throwable;

/**
 * The update: unpack and verify an uploaded release (prepare), swap it in (apply) and finish on the new code.
 */
class UpdateService
{
    public function __construct(
        private readonly PackageExtractor $extractor,
        private readonly Swapper $swapper,
    ) {}

    public function root(): string
    {
        return rtrim((string) config('release.update_root'), '/\\');
    }

    public function directory(): string
    {
        return rtrim((string) config('release.update_dir'), '/\\');
    }

    /**
     * The code in the root was installed from a release package (manifest next to a version number).
     * A development checkout must never be swapped out.
     */
    public function isReleaseInstall(): bool
    {
        return is_file($this->root().'/manifest.json')
            && is_file($this->root().'/manifest.sig')
            && $this->isVersion($this->codeVersion());
    }

    /**
     * The version of the code on disk (file VERSION in the application root).
     */
    public function codeVersion(): string
    {
        $file = $this->root().'/VERSION';

        return is_file($file) ? trim((string) file_get_contents($file)) : 'dev';
    }

    public function installedVersion(): string
    {
        return Installation::version() ?? $this->codeVersion();
    }

    /**
     * Unpack the upload into the staging area and verify it completely. Nothing of the running
     * application is changed; on any problem the staging area is deleted again.
     *
     * @throws UpdateException
     */
    public function prepare(string $zipPath): Candidate
    {
        $id = bin2hex(random_bytes(16));
        $dir = $this->directory().'/'.$id;
        $to = null;

        try {
            if (! $this->isReleaseInstall()) {
                throw new UpdateException('Dies ist keine Installation aus einem Release-Paket und kann nicht per Upload aktualisiert werden.');
            }

            $this->cleanUp();
            $this->extractor->extract($zipPath, $dir.'/staging');
            $manifest = $this->verify($dir.'/staging');
            $to = $manifest['version'];

            $from = $this->installedVersion();

            if (! $this->isVersion($to) || ! version_compare($to, $from, '>')) {
                throw new UpdateException("Version {$to} ist nicht neuer als die installierte Version {$from}.");
            }

            if (version_compare(PHP_VERSION, $manifest['min_php'], '<')) {
                throw new UpdateException("Version {$to} benötigt PHP {$manifest['min_php']} oder neuer (hier: ".PHP_VERSION.').');
            }

            $candidate = new Candidate($id, $from, $to, count(Manifest::files($dir.'/staging')) + 2);
            file_put_contents($dir.'/candidate.json', json_encode(['from' => $from, 'to' => $to, 'files' => $candidate->files], JSON_THROW_ON_ERROR));

            return $candidate;
        } catch (UpdateException $e) {
            $this->swapper->removeTree($dir);
            $this->audit(AuditAction::SystemUpdateFailed, array_filter(['to' => $to, 'reason' => $e->getMessage()]));

            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->swapper->removeTree($dir);
            $this->audit(AuditAction::SystemUpdateFailed, ['reason' => 'Das Paket konnte nicht verarbeitet werden.']);

            throw new UpdateException('Das Paket konnte nicht verarbeitet werden.', 0, $e);
        }
    }

    public function candidate(string $id): ?Candidate
    {
        if (! preg_match('/^[a-f0-9]{32}$/', $id)) {
            return null;
        }

        $file = $this->directory().'/'.$id.'/candidate.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data) || ! is_dir($this->directory().'/'.$id.'/staging')) {
            return null;
        }

        return new Candidate($id, (string) $data['from'], (string) $data['to'], (int) $data['files']);
    }

    public function discard(string $id): void
    {
        if (preg_match('/^[a-f0-9]{32}$/', $id)) {
            $this->swapper->removeTree($this->directory().'/'.$id);
        }
    }

    /**
     * Signature, hash of every file, no foreign files.
     *
     * @return array{version: string, min_php: string}
     *
     * @throws UpdateException
     */
    public function verify(string $directory): array
    {
        $keys = array_values(array_filter((array) config('release.public_keys'), 'is_string'));

        if ($keys === []) {
            throw new UpdateException('In dieser Version ist kein Schlüssel zur Prüfung von Updates hinterlegt.');
        }

        $problems = Manifest::verify($directory, $keys);

        if ($problems !== []) {
            throw new UpdateException('Das Paket ist nicht vertrauenswürdig und wurde verworfen: '.implode(' ', array_slice($problems, 0, 3)));
        }

        return Manifest::read($directory) ?? throw new UpdateException('Die Datei manifest.json im Paket ist nicht lesbar.');
    }

    /**
     * Swap the verified package in. The request ends with a raw redirect: after the swap the files on
     * disk are the new ones, so no further class of this request may be loaded.
     *
     * @throws UpdateException
     */
    public function apply(string $id, ExitHandler $exit): void
    {
        $candidate = $this->candidate($id) ?? throw new UpdateException('Das Update-Paket wurde nicht gefunden. Bitte laden Sie es erneut hoch.');
        $dir = $this->directory().'/'.$id;

        // Classes that might be needed after the swap are loaded now
        class_exists(UpdateException::class);

        try {
            $this->verify($dir.'/staging');
        } catch (UpdateException $e) {
            $this->discard($id);
            $this->audit(AuditAction::SystemUpdateFailed, ['to' => $candidate->to, 'reason' => $e->getMessage()]);

            throw $e;
        }

        $secret = bin2hex(random_bytes(8));
        $url = url('/'.$secret);
        $previous = $this->directory().'/previous';

        file_put_contents($this->directory().'/state.json', json_encode([
            'from' => $candidate->from,
            'to' => $candidate->to,
            'previous' => $previous,
        ], JSON_THROW_ON_ERROR));

        Artisan::call('down', ['--secret' => $secret]);

        try {
            $this->swapper->apply($this->root(), $dir.'/staging', $previous);
        } catch (UpdateException $e) {
            Artisan::call('up');
            @unlink($this->directory().'/state.json');
            $this->audit(AuditAction::SystemUpdateFailed, ['to' => $candidate->to, 'reason' => $e->getMessage()]);

            throw $e;
        }

        if (function_exists('opcache_reset')) {
            @opcache_reset();
        }

        $exit->redirectAndExit($url);
    }

    /**
     * Whether the code on disk is newer than what the database and marker know: an update was swapped in
     * (or uploaded by FTP) and its finishing step has not run yet.
     */
    public function pending(): bool
    {
        $installed = Installation::version();

        return $installed !== null && $this->isVersion($this->codeVersion()) && $installed !== $this->codeVersion();
    }

    /**
     * Run on the new code: migrations, permissions, caches, new version. A failed migration puts the previous
     * code back when this update was swapped in by the application (state file); after an FTP update the
     * administrator can try again.
     *
     * @throws UpdateException
     */
    public function finish(ExitHandler $exit, string $failureUrl): void
    {
        $to = $this->codeVersion();
        $from = $this->installedVersion();
        $state = $this->state();

        class_exists(UpdateException::class);

        try {
            Artisan::call('migrate', ['--force' => true]);
            PermissionSync::run();
            Artisan::call('optimize:clear');

            if (function_exists('opcache_reset')) {
                @opcache_reset();
            }
        } catch (Throwable $e) {
            report($e);
            $reason = 'Die Datenbankmigration ist fehlgeschlagen. Details stehen in storage/logs.';
            $this->audit(AuditAction::SystemUpdateFailed, ['from' => $from, 'to' => $to, 'reason' => $reason]);

            $rollback = $state !== null && ($state['to'] ?? null) === $to;
            Artisan::call('up');

            if ($rollback) {
                $this->swapper->rollback($this->root(), (string) $state['previous']);
                @unlink($this->directory().'/state.json');
                file_put_contents($this->directory().'/result.json', json_encode(['message' => "Das Update auf {$to} wurde zurückgenommen: {$reason}"]));
                $exit->redirectAndExit($failureUrl);

                return;
            }

            throw new UpdateException($reason, 0, $e);
        }

        Installation::setVersion($to);
        Artisan::call('up');
        @unlink($this->directory().'/state.json');
        $this->audit(AuditAction::SystemUpdated, ['from' => $from, 'to' => $to]);
    }

    /**
     * Message of an update that was rolled back (shown once on the update page).
     */
    public function takeResult(): ?string
    {
        $file = $this->directory().'/result.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        if (! is_array($data)) {
            return null;
        }

        @unlink($file);

        return isset($data['message']) ? (string) $data['message'] : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function state(): ?array
    {
        $file = $this->directory().'/state.json';
        $data = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;

        return is_array($data) ? $data : null;
    }

    /**
     * Leftovers of abandoned uploads (older than a day) are removed; the previous version and state files stay.
     */
    private function cleanUp(): void
    {
        foreach (glob($this->directory().'/*', GLOB_ONLYDIR) ?: [] as $dir) {
            if (preg_match('/^[a-f0-9]{32}$/', basename($dir)) && filemtime($dir) < time() - 86400) {
                $this->swapper->removeTree($dir);
            }
        }
    }

    private function isVersion(string $value): bool
    {
        return (bool) preg_match('/^\d+\.\d+\.\d+(-[0-9A-Za-z.-]+)?$/', $value);
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function audit(AuditAction $action, array $values): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => $action,
            'auditable_type' => AuditLog::class,
            'new_values' => $values,
            'ip_address' => Request::ip(),
            'user_agent' => Request::userAgent(),
        ]);
    }
}
