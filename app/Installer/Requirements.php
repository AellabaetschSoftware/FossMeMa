<?php

namespace App\Installer;

/**
 * What the server must offer before the wizard can continue. Blocking checks stop the wizard;
 * the others are shown as information.
 */
class Requirements
{
    public const MIN_PHP = '8.4.0';

    public const EXTENSIONS = ['dom', 'xmlreader', 'xmlwriter', 'simplexml', 'mbstring', 'openssl', 'pdo_mysql', 'zip', 'sodium', 'fileinfo'];

    /**
     * @return array<int, array{label: string, ok: bool, hint: string, blocking: bool}>
     */
    public function check(): array
    {
        $checks = [[
            'label' => 'PHP '.self::MIN_PHP.' oder neuer (gefunden: '.PHP_VERSION.')',
            'ok' => version_compare(PHP_VERSION, self::MIN_PHP, '>='),
            'hint' => 'Stellen Sie in der Verwaltung Ihres Hosters die PHP-Version 8.4 oder neuer ein.',
            'blocking' => true,
        ]];

        foreach (self::EXTENSIONS as $extension) {
            $checks[] = [
                'label' => 'PHP-Erweiterung '.$extension,
                'ok' => extension_loaded($extension),
                'hint' => 'Aktivieren Sie die PHP-Erweiterung "'.$extension.'" in der Verwaltung Ihres Hosters.',
                'blocking' => true,
            ];
        }

        foreach (['storage', 'bootstrap/cache'] as $directory) {
            $checks[] = [
                'label' => 'Ordner '.$directory.' ist beschreibbar',
                'ok' => is_writable(base_path($directory)),
                'hint' => 'Setzen Sie die Zugriffsrechte des Ordners "'.$directory.'" (samt Unterordnern) auf 755 oder 775.',
                'blocking' => true,
            ];
        }

        $checks[] = [
            'label' => 'Die Einstellungsdatei kann angelegt werden (storage/app)',
            'ok' => is_writable(storage_path('app')),
            'hint' => 'Der Assistent zeigt Ihnen sonst den Inhalt der Datei zum manuellen Hochladen.',
            'blocking' => false,
        ];

        $checks[] = [
            'label' => 'Upload-Limit: '.ini_get('upload_max_filesize').' (Datei) und '.ini_get('post_max_size').' (Anfrage)',
            'ok' => true,
            'hint' => 'Das Limit begrenzt später die Größe eines Update-Pakets.',
            'blocking' => false,
        ];

        return $checks;
    }

    public function passes(): bool
    {
        foreach ($this->check() as $check) {
            if ($check['blocking'] && ! $check['ok']) {
                return false;
            }
        }

        return true;
    }
}
