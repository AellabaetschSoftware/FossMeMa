<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Vorlage bearbeiten: {{ $template->name }}
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @include('templates._form', ['action' => route('templates.update', $template), 'template' => $template])
        </div>
    </div>
</x-app-layout>
