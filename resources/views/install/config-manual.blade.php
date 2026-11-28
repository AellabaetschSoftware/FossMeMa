<x-installer-layout current="database">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Einstellungsdatei hochladen</h1>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Der Assistent darf auf diesem Webspace keine Dateien anlegen. Die Verbindung zur Datenbank funktioniert. Speichern Sie den folgenden Inhalt als Datei
        <code class="font-mono">{{ $path }}</code> und laden Sie sie per FTP hoch. Danach geht es hier weiter. Bewahren Sie keine Kopien der Datei auf dem Webspace auf.
    </p>

    @if ($errors->any())
        <div class="mt-4 border border-red-400 bg-red-100 px-4 py-3 text-sm text-red-700 dark:border-red-600 dark:bg-red-900/50 dark:text-red-300" role="alert">
            @foreach ($errors->all() as $error)
                <p>{{ $error }}</p>
            @endforeach
        </div>
    @endif

    <label for="config-content" class="mt-4 block text-sm font-medium text-gray-700 dark:text-gray-300">Inhalt der Datei</label>
    <textarea id="config-content" readonly rows="14"
        class="mt-1 block w-full rounded-md border-gray-300 font-mono text-xs dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300">{{ $content }}</textarea>

    <form method="POST" action="{{ route('install.database.manual') }}" class="mt-6 flex justify-end">
        @csrf
        <x-button variant="primary" type="submit">Die Datei ist hochgeladen</x-button>
    </form>
</x-installer-layout>
