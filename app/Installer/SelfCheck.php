<?php

namespace App\Installer;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Checks shown when the wizard is done. They are warnings, never blockers: a request of the server to itself
 * can fail on some hosts.
 */
class SelfCheck
{
    /**
     * @return array<int, array{label: string, ok: bool, hint: string}>
     */
    public function run(Request $request): array
    {
        $base = rtrim($request->getSchemeAndHttpHost().$request->getBasePath(), '/');

        return [
            [
                'label' => 'Die Einstellungsdatei ist von außen nicht lesbar',
                'ok' => ! $this->exposes($base.'/storage/app/config.php') && ! $this->exposes($base.'/.env'),
                'hint' => 'Ihr Webserver liefert Dateien mit Zugangsdaten aus. Prüfen Sie, dass die .htaccess im Hauptordner wirkt, oder lassen Sie den Document Root auf den Ordner "public" zeigen.',
            ],
            [
                'label' => 'Die Seite wird über https ausgeliefert',
                'ok' => $request->isSecure(),
                'hint' => 'Richten Sie bei Ihrem Hoster ein SSL-Zertifikat ein und rufen Sie die Anwendung über https auf. Passwörter werden sonst unverschlüsselt übertragen.',
            ],
            [
                'label' => 'Der Ordner storage ist beschreibbar',
                'ok' => is_writable(storage_path()),
                'hint' => 'Setzen Sie die Zugriffsrechte des Ordners storage (samt Unterordnern) auf 755 oder 775.',
            ],
            [
                'label' => 'Der Debug-Modus ist aus',
                'ok' => ! config('app.debug'),
                'hint' => 'Mit Debug-Modus zeigen Fehlerseiten Code und Einstellungen. Prüfen Sie APP_DEBUG in storage/app/config.php.',
            ],
        ];
    }

    private function exposes(string $url): bool
    {
        try {
            $body = Http::timeout(3)->withoutVerifying()->get($url)->body();
        } catch (Throwable) {
            return false;
        }

        return str_contains($body, 'DB_PASSWORD') || str_contains($body, 'APP_KEY');
    }
}
