<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Vorschau fuer: {{ $member->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    @if ($previewSubject)
                        <div class="mb-4">
                            <span class="text-sm font-medium text-gray-500">Betreff:</span>
                            <span class="text-sm text-gray-900">{{ $previewSubject }}</span>
                        </div>
                    @endif

                    <div class="border border-gray-200 rounded-md p-6 prose max-w-none">
                        {!! $previewBody !!}
                    </div>
                </div>
            </div>

            <div class="mt-6">
                <button onclick="window.history.back()" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition ease-in-out duration-150">
                    Zurueck
                </button>
            </div>
        </div>
    </div>
</x-app-layout>
