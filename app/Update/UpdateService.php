<?php

namespace App\Update;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Release\Manifest;
use App\Support\Installation;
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
