<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                SEPA-Export: {{ $sepaExport->file_name }}
            </h1>
            <x-button variant="secondary" href="{{ route('sepa-exports.index') }}">
                Zurück
            </x-button>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

            <!-- Details -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-xs sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Export-Details</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-3 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Message-ID</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100 font-mono">{{ $sepaExport->message_id }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Abrechnungslauf</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                <a href="{{ route('billing-runs.show', $sepaExport->billingRun) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                    {{ $sepaExport->billingRun->name }}
                                </a>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Einzugsdatum</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $sepaExport->collection_date->format('d.m.Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Gesamtbetrag</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100 font-bold">{{ number_format((float) $sepaExport->total_amount, 2, ',', '.') }} EUR</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Transaktionen</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $sepaExport->transaction_count }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="mt-1 text-sm">
                                <x-badge color="blue">
                                    {{ $sepaExport->status_label }}
                                </x-badge>
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Erstellt von</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $sepaExport->creator?->name ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Erstellt am</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $sepaExport->created_at->format('d.m.Y H:i') }}</dd>
                        </div>
                        @if ($sepaExport->downloaded_at)
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Heruntergeladen am</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $sepaExport->downloaded_at->format('d.m.Y H:i') }}</dd>
                        </div>
                        @endif
                        @if ($sepaExport->file_hash)
                        <div class="md:col-span-3">
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">SHA-256 Hash</dt>
                            <dd class="mt-1 text-xs text-gray-500 dark:text-gray-400 font-mono break-all">{{ $sepaExport->file_hash }}</dd>
                        </div>
                        @endif
                    </dl>

                    <!-- Actions -->
                    <div class="mt-6 flex space-x-3">
                        <x-button variant="success" href="{{ route('sepa-exports.download', $sepaExport) }}">
                            XML herunterladen
                        </x-button>

                        @can('billing.export')
                            @if (in_array($sepaExport->status, ['created', 'downloaded']))
                            <form method="POST" action="{{ route('sepa-exports.update-status', $sepaExport) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="submitted">
                                <x-button variant="primary" type="submit" onclick="return confirm('Status auf eingereicht setzen?')">
                                    Als eingereicht markieren
                                </x-button>
                            </form>
                            @endif

                            @if ($sepaExport->status === 'submitted')
                            <form method="POST" action="{{ route('sepa-exports.update-status', $sepaExport) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="processed">
                                <x-button variant="success" type="submit" onclick="return confirm('Alle Transaktionen als erfolgreich verarbeitet markieren?')">
                                    Als verarbeitet markieren
                                </x-button>
                            </form>
                            <form method="POST" action="{{ route('sepa-exports.update-status', $sepaExport) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <x-button variant="danger" type="submit" onclick="return confirm('Export als abgelehnt markieren?')">
                                    Als abgelehnt markieren
                                </x-button>
                            </form>
                            @endif
                        @endcan
                    </div>
                </div>
            </div>

            <!-- Transactions -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xs sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Transaktionen ({{ $sepaExport->transactions->count() }})</h3>
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mitglied</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rechnungsnr.</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mandatsreferenz</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sequenztyp</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Betrag</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($sepaExport->transactions as $transaction)
                                <tr>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ $transaction->member->full_name }}
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $transaction->member->member_number }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        {{ $transaction->invoice->invoice_number }}
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400 font-mono">
                                        {{ $transaction->mandate_reference }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $transaction->sequence_type_label }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @switch($transaction->status)
                                            @case('pending')
                                                <x-badge color="yellow">Ausstehend</x-badge>
                                                @break
                                            @case('success')
                                                <x-badge color="green">Erfolgreich</x-badge>
                                                @break
                                            @case('returned')
                                                <x-badge color="orange">Rückgabe</x-badge>
                                                @break
                                            @case('rejected')
                                                <x-badge color="red">Abgelehnt</x-badge>
                                                @break
                                        @endswitch
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-gray-900 dark:text-gray-100">
                                        {{ number_format((float) $transaction->amount, 2, ',', '.') }} EUR
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Keine Transaktionen vorhanden.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
