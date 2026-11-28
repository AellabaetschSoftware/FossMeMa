<?php

namespace App\Update;

/**
 * What the update page checks before it offers the upload.
 */
class UpdateRequirements
{
    /** A release is about 14 MB; below this limit the upload cannot work */
    public const MIN_UPLOAD_BYTES = 20 * 1024 * 1024;

    public function __construct(private readonly UpdateService $service) {}

    /**
     * @return array<int, array{label: string, ok: bool, hint: ?string}>
     */
    public function check(): array
    {
        $root = (string) config('release.update_root');
        $limit = $this->uploadLimit();

        return [
            [
                'label' => 'Release-Installation',
                'ok' => $this->service->isReleaseInstall(),
                'hint' => 'Dies ist keine Installation aus einem Release-Paket (Entwicklungsumgebung); sie kann nicht per Upload aktualisiert werden.',
            ],
            [
                'label' => 'PHP-Erweiterungen zip und sodium',
                'ok' => extension_loaded('zip') && extension_loaded('sodium'),
                'hint' => 'Bitten Sie Ihren Hoster, die PHP-Erweiterungen zip und sodium zu aktivieren.',
            ],
            [
                'label' => 'Anwendungsordner beschreibbar',
                'ok' => is_writable($root) && is_writable($root.'/app') && is_writable($root.'/vendor'),
                'hint' => 'Der Webserver muss die Ordner der Anwendung umbenennen dürfen. Andernfalls aktualisieren Sie manuell per FTP.',
            ],
            [
                'label' => 'Upload-Limit mindestens 20 MB (aktuell '.$this->formatBytes($limit).')',
                'ok' => $limit >= self::MIN_UPLOAD_BYTES,
                'hint' => 'Erhöhen Sie upload_max_filesize und post_max_size beim Hoster oder aktualisieren Sie manuell per FTP.',
            ],
        ];
    }

    public function passes(): bool
    {
        return collect($this->check())->every(fn (array $check) => $check['ok']);
    }

    public function uploadLimit(): int
    {
        return min($this->bytes((string) ini_get('upload_max_filesize')), $this->bytes((string) ini_get('post_max_size')));
    }

    private function bytes(string $value): int
    {
        $value = trim($value);

        if ($value === '' || $value === '0' || $value === '-1') {
            return PHP_INT_MAX;
        }

        $number = (int) $value;

        return match (strtolower(substr($value, -1))) {
            'g' => $number * 1024 ** 3,
            'm' => $number * 1024 ** 2,
            'k' => $number * 1024,
            default => $number,
        };
    }

    private function formatBytes(int $bytes): string
    {
        return $bytes === PHP_INT_MAX ? 'unbegrenzt' : round($bytes / 1048576, 1).' MB';
    }
}
