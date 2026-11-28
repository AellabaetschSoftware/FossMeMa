<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Update abschließen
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
            <div class="max-w-3xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                <p class="text-sm text-gray-700 dark:text-gray-300">
                    Die neuen Dateien der Version <strong class="text-gray-900 dark:text-gray-100">{{ $to }}</strong> sind installiert, die Datenbank kennt noch Version {{ $from }}.
                    Bis das Update abgeschlossen ist, sehen andere Benutzer einen Wartungshinweis.
                </p>
                <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
                    Der Abschluss aktualisiert die Datenbank, ergänzt neue Berechtigungen und leert den Zwischenspeicher. Haben Sie vorher eine Datenbanksicherung erstellt?
                </p>
                <form method="POST" action="{{ route('update.finish.run') }}" class="mt-6">
                    @csrf
                    <x-button variant="primary" type="submit">Update abschließen</x-button>
                </form>
            </div>
        </div>
    </div>
</x-app-layout>
