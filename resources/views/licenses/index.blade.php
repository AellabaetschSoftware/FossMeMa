<x-public-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Lizenzen und Komponenten
        </h1>
    </x-slot>

    <div class="space-y-4">
        <p class="max-w-3xl text-sm text-gray-700 dark:text-gray-300">
            {{ config('app.name') }} ist freie Software und baut auf den folgenden Open-Source-Komponenten auf. Jede Komponente steht unter ihrer eigenen Lizenz; die vollständigen Lizenztexte finden Sie in der Liste.
        </p>

        @if (count($lgpl) > 0)
            <div id="lgpl-notice" class="max-w-3xl border border-gray-200 bg-white p-4 text-sm text-gray-700 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-300">
                Einige Bibliotheken ({{ implode(', ', $lgpl) }}) stehen unter der GNU Lesser General Public License (LGPL). Sie werden unverändert als lesbarer Quellcode im Verzeichnis <code>vendor/</code> der Anwendung ausgeliefert und können dort durch eine eigene Version ersetzt werden.
            </div>
        @endif

        @unless ($complete)
            <div class="max-w-3xl border border-orange-400 bg-orange-100 px-4 py-3 text-sm text-orange-800 dark:border-orange-600 dark:bg-orange-900/50 dark:text-orange-200">
                Entwicklungsansicht: Die Liste ist nur in Release-Paketen vollständig. Hier werden nur die PHP-Pakete angezeigt, die Frontend-Komponenten fehlen.
            </div>
        @endunless

        <div class="border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
            <table class="table-stack min-w-full text-sm">
                <thead class="border-b border-gray-200 bg-gray-50 text-start dark:border-gray-700 dark:bg-gray-900/40">
                    <tr>
                        <th scope="col" class="px-4 py-2 text-start font-medium text-gray-600 dark:text-gray-300">Komponente</th>
                        <th scope="col" class="px-4 py-2 text-start font-medium text-gray-600 dark:text-gray-300">Version</th>
                        <th scope="col" class="px-4 py-2 text-start font-medium text-gray-600 dark:text-gray-300">Lizenz</th>
                        <th scope="col" class="px-4 py-2 text-start font-medium text-gray-600 dark:text-gray-300">Lizenztext</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                    @foreach ($components as $component)
                        <tr>
                            <td class="px-4 py-2 align-top text-gray-900 dark:text-gray-100">
                                @if (! empty($component['homepage']) && preg_match('#^https?://#', $component['homepage']))
                                    <a href="{{ $component['homepage'] }}" rel="noopener noreferrer" class="text-brand-700 underline hover:text-brand-900 dark:text-brand-300 dark:hover:text-brand-100">{{ $component['name'] }}</a>
                                @else
                                    {{ $component['name'] }}
                                @endif
                            </td>
                            <td class="px-4 py-2 align-top text-gray-700 dark:text-gray-300">{{ $component['version'] }}</td>
                            <td class="px-4 py-2 align-top text-gray-700 dark:text-gray-300">{{ implode(', ', $component['licenses']) }}</td>
                            <td class="px-4 py-2 align-top text-gray-700 dark:text-gray-300">
                                <details>
                                    <summary class="cursor-pointer text-brand-700 dark:text-brand-300">Anzeigen</summary>
                                    <pre class="mt-2 max-h-80 overflow-auto whitespace-pre-wrap border border-gray-200 bg-gray-50 p-3 text-xs dark:border-gray-700 dark:bg-gray-900">{{ $component['text'] }}</pre>
                                </details>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</x-public-layout>
