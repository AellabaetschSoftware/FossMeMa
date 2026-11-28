<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Abrechnungsläufe
            </h1>
            @can('billing.run')
            <x-button variant="primary" href="{{ route('billing-runs.create') }}">
                Neuer Abrechnungslauf
            </x-button>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded-sm">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Filter -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-4">
                    <form method="GET" action="{{ route('billing-runs.index') }}" class="flex flex-wrap gap-4 items-end">
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                            <select name="status" id="status"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
                                <option value="">Alle</option>
                                <option value="draft" {{ request('status') === 'draft' ? 'selected' : '' }}>Entwurf</option>
                                <option value="preview" {{ request('status') === 'preview' ? 'selected' : '' }}>Vorschau</option>
                                <option value="confirmed" {{ request('status') === 'confirmed' ? 'selected' : '' }}>Bestätigt</option>
                                <option value="executed" {{ request('status') === 'executed' ? 'selected' : '' }}>Ausgeführt</option>
                                <option value="cancelled" {{ request('status') === 'cancelled' ? 'selected' : '' }}>Storniert</option>
                            </select>
                        </div>
                        <div class="flex space-x-2">
                            <x-button variant="primary" type="submit">
                                Filtern
                            </x-button>
                            <x-button variant="secondary" href="{{ route('billing-runs.index') }}">
                                Zurücksetzen
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <div class="overflow-x-auto">
                    <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Zyklus</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Zeitraum</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Betrag</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Mitglieder</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-300">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($billingRuns as $run)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                        <a href="{{ route('billing-runs.show', $run) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">
                                            {{ $run->name }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $run->billing_cycle_label }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $run->period_from->format('d.m.Y') }} - {{ $run->period_to->format('d.m.Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100 font-medium">
                                        {{ number_format((float) $run->total_amount, 2, ',', '.') }} EUR
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $run->total_members }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        <x-badge :color="$run->status_color">
                                            {{ $run->status_label }}
                                        </x-badge>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="{{ route('billing-runs.show', $run) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">Details</a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Keine Abrechnungsläufe vorhanden.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>

                    <div class="mt-4">
                        {{ $billingRuns->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
