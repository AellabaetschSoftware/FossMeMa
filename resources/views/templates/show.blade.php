<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Vorlage: {{ $template->name }}
            </h1>
            <div class="flex flex-wrap gap-2">
                @can('templates.edit')
                <x-button variant="primary" href="{{ route('templates.edit', $template) }}">
                    Bearbeiten
                </x-button>
                @endcan
                <x-button variant="secondary" href="{{ route('templates.index') }}">
                    Zurück
                </x-button>
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            <!-- Metadata -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Allgemeine Daten</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Name</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $template->name }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Typ</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $template->type_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Kategorie</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $template->category_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Betreff</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $template->subject ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="mt-1">
                                @if ($template->is_active)
                                    <x-badge color="green">Aktiv</x-badge>
                                @else
                                    <x-badge color="gray">Inaktiv</x-badge>
                                @endif
                                @if ($template->is_default)
                                    <x-badge color="brand" class="ml-1">Standardvorlage</x-badge>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Erstellt</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $template->created_at?->format('d.m.Y H:i') }}
                                @if ($template->creator)
                                    von {{ $template->creator->name }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Preview -->
            <div class="mt-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Vorschau</h3>
                    <div class="border border-gray-200 dark:border-gray-700 rounded-md p-4 prose dark:prose-invert max-w-none dark:text-gray-100">
                        {!! $template->body !!}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
