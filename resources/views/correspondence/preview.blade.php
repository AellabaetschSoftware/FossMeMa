<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Vorschau für: {{ $member->full_name }}
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    @if ($previewSubject)
                        <div class="mb-4">
                            <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Betreff:</span>
                            <span class="text-sm text-gray-900 dark:text-gray-100">{{ $previewSubject }}</span>
                        </div>
                    @endif

                    <div class="border border-gray-200 dark:border-gray-700 rounded-md p-6 prose dark:prose-invert max-w-none dark:text-gray-100">
                        {!! $previewBody !!}
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <x-button variant="secondary" onclick="window.history.back()" type="submit">
                    Zurück
                </x-button>
            </div>
        </div>
    </div>
</x-app-layout>
