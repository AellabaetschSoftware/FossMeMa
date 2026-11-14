<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                SEPA-Export: {{ $sepaExport->file_name }}
            </h2>
            <a href="{{ route('sepa-exports.index') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
                Zurück
            </a>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded">
                    {{ session('error') }}
                </div>
            @endif

            <!-- Details -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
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
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-300">
                                    {{ $sepaExport->status_label }}
                                </span>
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
                        <a href="{{ route('sepa-exports.download', $sepaExport) }}" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition ease-in-out duration-150">
                            XML herunterladen
                        </a>

                        @can('billing.export')
                            @if (in_array($sepaExport->status, ['created', 'downloaded']))
                            <form method="POST" action="{{ route('sepa-exports.update-status', $sepaExport) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="submitted">
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition ease-in-out duration-150" onclick="return confirm('Status auf eingereicht setzen?')">
                                    Als eingereicht markieren
                                </button>
                            </form>
                            @endif

                            @if ($sepaExport->status === 'submitted')
                            <form method="POST" action="{{ route('sepa-exports.update-status', $sepaExport) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="processed">
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition ease-in-out duration-150" onclick="return confirm('Alle Transaktionen als erfolgreich verarbeitet markieren?')">
                                    Als verarbeitet markieren
                                </button>
                            </form>
                            <form method="POST" action="{{ route('sepa-exports.update-status', $sepaExport) }}">
                                @csrf
                                @method('PATCH')
                                <input type="hidden" name="status" value="rejected">
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition ease-in-out duration-150" onclick="return confirm('Export als abgelehnt markieren?')">
                                    Als abgelehnt markieren
                                </button>
                            </form>
                            @endif
                        @endcan
                    </div>
                </div>
            </div>

            <!-- Transactions -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Transaktionen ({{ $sepaExport->transactions->count() }})</h3>
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mitglied</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Rechnungsnr.</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mandatsreferenz</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Sequenztyp</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Betrag</th>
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
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 dark:bg-yellow-900/50 text-yellow-800 dark:text-yellow-300">Ausstehend</span>
                                                @break
                                            @case('success')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-300">Erfolgreich</span>
                                                @break
                                            @case('returned')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-orange-100 text-orange-800">Rückgabe</span>
                                                @break
                                            @case('rejected')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300">Abgelehnt</span>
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
