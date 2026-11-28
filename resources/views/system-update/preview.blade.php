<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Update bestätigen
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="max-w-3xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Das Paket ist signiert und unverändert. Die Anwendung wird von Version
                    <strong class="text-gray-900 dark:text-gray-100">{{ $candidate->from }}</strong> auf
                    <strong class="text-gray-900 dark:text-gray-100">{{ $candidate->to }}</strong> aktualisiert
                    ({{ $candidate->files }} Dateien).
                </p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Während des Updates ist die Anwendung kurz nicht erreichbar. Die bisherige Version bleibt unter <code>storage/app/update/previous</code> erhalten. Die Datenbank wird automatisch migriert; das lässt sich nicht rückgängig machen.
                </p>

                <form method="POST" action="{{ route('system-update.apply', $candidate->id) }}" class="mt-6"
                      data-confirm="Die Anwendung wird jetzt auf Version {{ $candidate->to }} aktualisiert." data-confirm-title="Update installieren" data-confirm-button="Aktualisieren" data-confirm-variant="danger">
                    @csrf
                    <div class="flex items-start gap-2">
                        <input type="checkbox" id="backup_confirmed" name="backup_confirmed" value="1" required
                               class="mt-1 rounded-sm border-gray-300 dark:border-gray-600 dark:bg-gray-700">
                        <label for="backup_confirmed" class="text-sm text-gray-700 dark:text-gray-300">Ich habe eine Datenbanksicherung erstellt</label>
                    </div>
                    @error('backup_confirmed')
                        <p class="mt-1 text-sm text-red-600 dark:text-red-400">{{ $message }}</p>
                    @enderror
                    <div class="mt-4 flex flex-wrap gap-2">
                        <x-button variant="danger" type="submit">Jetzt aktualisieren</x-button>
                    </div>
                </form>
                <form method="POST" action="{{ route('system-update.discard', $candidate->id) }}" class="mt-2">
                    @csrf
                    @method('DELETE')
                    <x-button variant="secondary" type="submit">Verwerfen</x-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
