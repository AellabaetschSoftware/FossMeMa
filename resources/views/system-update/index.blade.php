<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            System-Update
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 border border-green-400 bg-green-100 px-4 py-3 text-green-700 dark:border-green-600 dark:bg-green-900/50 dark:text-green-300">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="mb-4 border border-red-400 bg-red-100 px-4 py-3 text-red-700 dark:border-red-600 dark:bg-red-900/50 dark:text-red-300">{{ session('error') }}</div>
            @endif
            @if ($rolledBack)
                <div class="mb-4 border border-orange-400 bg-orange-100 px-4 py-3 text-orange-800 dark:border-orange-600 dark:bg-orange-900/50 dark:text-orange-200">{{ $rolledBack }}</div>
            @endif

            <div class="max-w-3xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Installierte Version: <strong class="text-gray-900 dark:text-gray-100">{{ $version }}</strong>
                </p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Laden Sie das ZIP-Paket einer neuen Version (von der Release-Seite des Projekts) hoch. Die Anwendung prüft die Signatur und jede Datei, bevor etwas geändert wird, zeigt Ihnen dann die neue Version zur Bestätigung und aktualisiert die Datenbank automatisch.
                </p>

                <h2 class="mt-6 text-base font-semibold text-gray-900 dark:text-gray-100">Voraussetzungen</h2>
                <ul class="mt-2 divide-y divide-gray-200 border border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
                    @foreach ($checks as $check)
                        <li class="px-4 py-3">
                            <div class="flex items-start justify-between gap-4">
                                <span class="text-gray-900 dark:text-gray-100">{{ $check['label'] }}</span>
                                @if ($check['ok'])
                                    <x-badge color="green">In Ordnung</x-badge>
                                @else
                                    <x-badge color="orange">Nicht erfüllt</x-badge>
                                @endif
                            </div>
                            @unless ($check['ok'])
                                <p class="mt-1 text-gray-600 dark:text-gray-300">{{ $check['hint'] }}</p>
                            @endunless
                        </li>
                    @endforeach
                </ul>

                @if ($passes)
                    <form method="POST" action="{{ route('system-update.upload') }}" enctype="multipart/form-data" class="mt-6">
                        @csrf
                        <label for="package" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Update-Paket (ZIP)</label>
                        <input type="file" id="package" name="package" accept=".zip,application/zip" required
                               class="mt-1 block w-full text-sm text-gray-700 dark:text-gray-300">
                        @error('package')
                            <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                        @enderror
                        <div class="mt-4">
                            <x-button variant="primary" type="submit">Hochladen und prüfen</x-button>
                        </div>
                    </form>
                @else
                    <p class="mt-6 text-sm text-gray-600 dark:text-gray-300">
                        Ein Update per Upload ist hier nicht möglich. Alternativ ersetzen Sie die Dateien per FTP durch die des neuen Releases (den Ordner <code>storage</code> und die <code>.htaccess</code> behalten) und melden sich danach als Administrator an, um das Update abzuschließen.
                    </p>
                @endif
            </div>
        </div>
    </div>
</x-app-layout>
