<x-installer-layout current="requirements">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Willkommen bei der Einrichtung</h1>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        In wenigen Schritten richten Sie die Vereinsverwaltung ein. Zuerst prüfen wir, ob Ihr Webspace alles mitbringt.
    </p>

    <ul class="mt-6 divide-y divide-gray-200 border border-gray-200 text-sm dark:divide-gray-700 dark:border-gray-700">
        @foreach ($checks as $check)
            <li class="px-4 py-3">
                <div class="flex items-start justify-between gap-4">
                    <span class="text-gray-900 dark:text-gray-100">{{ $check['label'] }}</span>
                    @if ($check['ok'])
                        <x-badge color="green">In Ordnung</x-badge>
                    @elseif ($check['blocking'])
                        <x-badge color="red">Fehlt</x-badge>
                    @else
                        <x-badge color="yellow">Hinweis</x-badge>
                    @endif
                </div>
                @unless ($check['ok'])
                    <p class="mt-1 text-gray-600 dark:text-gray-300">{{ $check['hint'] }}</p>
                @endunless
            </li>
        @endforeach
    </ul>

    <div class="mt-6 flex justify-end">
        @if ($passes)
            <form method="POST" action="{{ route('install.requirements') }}">
                @csrf
                <x-button variant="primary" type="submit">Weiter</x-button>
            </form>
        @else
            <p class="text-sm text-red-700 dark:text-red-300">Bitte beheben Sie zuerst die markierten Punkte und laden Sie die Seite neu.</p>
        @endif
    </div>
</x-installer-layout>
