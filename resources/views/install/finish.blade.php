<x-installer-layout current="finish">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Fertig: die Einrichtung ist abgeschlossen</h1>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Der Administrator und die Grunddaten sind angelegt. Diese Seite sehen Sie nur jetzt; der Einrichtungsassistent ist ab sofort gesperrt.
    </p>

    <h2 class="mt-6 text-base font-semibold text-gray-900 dark:text-gray-100">Prüfung Ihrer Installation</h2>
    <ul class="mt-2 divide-y divide-gray-200 border border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
        @foreach ($checks as $check)
            <li class="px-4 py-3">
                <div class="flex items-start justify-between gap-4">
                    <span class="text-gray-900 dark:text-gray-100">{{ $check['label'] }}</span>
                    @if ($check['ok'])
                        <x-badge color="green">In Ordnung</x-badge>
                    @else
                        <x-badge color="orange">Bitte prüfen</x-badge>
                    @endif
                </div>
                @unless ($check['ok'])
                    <p class="mt-1 text-gray-600 dark:text-gray-300">{{ $check['hint'] }}</p>
                @endunless
            </li>
        @endforeach
    </ul>

    <h2 class="mt-6 text-base font-semibold text-gray-900 dark:text-gray-100">Zeitgesteuerte Aufgaben (Cron)</h2>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Tragen Sie bei Ihrem Hoster einen Cron-Job ein, der jede Minute läuft und das Protokoll aufräumt. Ohne Cron-Job wird das Protokoll beim ersten Anmelden des Tages aufgeräumt.
    </p>
    <pre class="mt-2 overflow-x-auto border border-gray-200 bg-gray-50 p-3 font-mono text-xs text-gray-800 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-200">{{ $cron }}</pre>

    <h2 class="mt-6 text-base font-semibold text-gray-900 dark:text-gray-100">Sicherung</h2>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Sichern Sie die Datenbank und die Datei <code class="font-mono">storage/app/config.php</code> gemeinsam. Der darin enthaltene Schlüssel verschlüsselt IBANs und das SMTP-Passwort;
        ohne ihn lassen sich diese Daten nicht wiederherstellen. Legen Sie keine Kopien dieser Datei auf dem Webspace ab.
    </p>

    <div class="mt-6 flex justify-end">
        <x-button variant="primary" href="{{ route('login') }}">Zur Anmeldung</x-button>
    </div>
</x-installer-layout>
