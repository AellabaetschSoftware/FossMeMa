<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Abrechnungslauf: {{ $billingRun->name }}
            </h2>
            <a href="{{ route('billing-runs.index') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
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

            @if (!empty($missingSepaData) && $billingRun->status !== 'cancelled')
                <div class="mb-4 bg-amber-100 dark:bg-amber-900/50 border border-amber-400 dark:border-amber-600 text-amber-800 dark:text-amber-200 px-4 py-3 rounded">
                    <div class="flex">
                        <div class="flex-shrink-0">
                            <svg class="h-5 w-5 text-amber-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium">SEPA-Abrechnung nicht möglich</h3>
                            <p class="mt-1 text-sm">
                                Folgende Pflichtdaten für die SEPA-Abrechnung fehlen in den
                                <a href="{{ route('club.edit') }}" class="font-medium underline hover:text-amber-900">Vereinsdaten</a>:
                                <strong>{{ implode(', ', $missingSepaData) }}</strong>
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Status workflow -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Workflow</h3>
                    <div class="flex items-center gap-x-2 sm:gap-x-4">
                        @php
                            $steps = ['draft' => 'Entwurf', 'preview' => 'Vorschau', 'confirmed' => 'Bestätigt', 'executed' => 'Ausgeführt'];
                            $stepKeys = array_keys($steps);
                            $currentIndex = array_search($billingRun->status, $stepKeys);
                            if ($currentIndex === false) $currentIndex = -1;
                        @endphp
                        @foreach ($steps as $key => $label)
                            @php
                                $index = array_search($key, $stepKeys);
                                $isActive = $key === $billingRun->status;
                                $isDone = $index < $currentIndex;
                            @endphp
                            <div class="flex items-center">
                                <div class="flex items-center justify-center w-8 h-8 rounded-full {{ $isDone ? 'bg-green-500 text-white' : ($isActive ? 'bg-indigo-600 text-white' : 'bg-gray-200 dark:bg-gray-600 text-gray-500 dark:text-gray-400') }}">
                                    @if ($isDone)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </div>
                                <span class="ml-2 text-sm {{ $isActive ? 'font-bold text-indigo-600 dark:text-indigo-400' : ($isDone ? 'hidden text-green-600 dark:text-green-400 sm:inline' : 'hidden text-gray-500 dark:text-gray-400 sm:inline') }}">{{ $label }}</span>
                            </div>
                            @if (!$loop->last)
                                <div class="h-0.5 min-w-3 flex-1 {{ $isDone ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-600' }}"></div>
                            @endif
                        @endforeach

                        @if ($billingRun->status === 'cancelled')
                            <div class="ml-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300">Storniert</span>
                            </div>
                        @endif
                    </div>

                    <!-- Action buttons -->
                    <div class="mt-6 flex space-x-3">
                        @if ($billingRun->status === 'draft')
                            @can('billing.run')
                            <form method="POST" action="{{ route('billing-runs.preview', $billingRun) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-yellow-500 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-yellow-600 transition ease-in-out duration-150">
                                    Vorschau generieren
                                </button>
                            </form>
                            @endcan
                        @endif

                        @if ($billingRun->status === 'preview')
                            @can('billing.confirm')
                            <form method="POST" action="{{ route('billing-runs.confirm', $billingRun) }}" onsubmit="return confirm('Abrechnungslauf wirklich bestätigen?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-blue-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-blue-700 transition ease-in-out duration-150">
                                    Bestätigen
                                </button>
                            </form>
                            @endcan
                        @endif

                        @if ($billingRun->status === 'confirmed')
                            @can('billing.run')
                            <form method="POST" action="{{ route('billing-runs.execute', $billingRun) }}" onsubmit="return confirm('Abrechnungslauf ausführen? Rechnungen werden erstellt und können nicht rückgängig gemacht werden.')">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-green-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-green-700 transition ease-in-out duration-150">
                                    Ausführen
                                </button>
                            </form>
                            @endcan
                        @endif

                        @if ($billingRun->status === 'executed')
                            @can('billing.export')
                            <form method="POST" action="{{ route('billing-runs.sepa-export', $billingRun) }}">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-purple-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-purple-700 transition ease-in-out duration-150">
                                    SEPA-Export erstellen
                                </button>
                            </form>
                            @endcan
                        @endif

                        @if (!in_array($billingRun->status, ['executed', 'cancelled']))
                            @can('billing.run')
                            <form method="POST" action="{{ route('billing-runs.cancel', $billingRun) }}" onsubmit="return confirm('Abrechnungslauf wirklich stornieren?')">
                                @csrf
                                <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-red-700 transition ease-in-out duration-150">
                                    Stornieren
                                </button>
                            </form>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Details</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-4">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Abrechnungszyklus</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->billing_cycle_label }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Fälligkeitsdatum</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->due_date->format('d.m.Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Zeitraum</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->period_from->format('d.m.Y') }} - {{ $billingRun->period_to->format('d.m.Y') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Einmalige Gebühren</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->include_one_time_fees ? 'Ja' : 'Nein' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Erstellt von</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->creator?->name ?? '-' }}</dd>
                        </div>
                        @if ($billingRun->confirmer)
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Bestätigt von</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->confirmer->name }}</dd>
                        </div>
                        @endif
                        @if ($billingRun->execution_date)
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Ausgeführt am</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->execution_date->format('d.m.Y') }}</dd>
                        </div>
                        @endif
                        @if ($billingRun->notes)
                        <div class="md:col-span-2">
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Notizen</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $billingRun->notes }}</dd>
                        </div>
                        @endif
                    </dl>
                </div>
            </div>

            <!-- Totals -->
            @if ($billingRun->total_amount > 0 || $preview)
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Zusammenfassung</h3>
                    @php
                        $totals = $preview ? $preview['totals'] : [
                            'total_amount' => $billingRun->total_amount,
                            'total_members' => $billingRun->total_members,
                            'total_sepa_amount' => $billingRun->total_sepa_amount,
                            'total_cash_amount' => $billingRun->total_cash_amount,
                            'total_transfer_amount' => $billingRun->total_transfer_amount,
                        ];
                    @endphp
                    <div class="grid grid-cols-2 md:grid-cols-5 gap-4">
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ number_format($totals['total_amount'], 2, ',', '.') }} EUR</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Gesamtbetrag</p>
                        </div>
                        <div class="bg-gray-50 dark:bg-gray-700 rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-gray-900 dark:text-gray-100">{{ $totals['total_members'] }}</p>
                            <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">Mitglieder</p>
                        </div>
                        <div class="bg-blue-50 dark:bg-blue-900/30 rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-blue-900 dark:text-blue-200">{{ number_format($totals['total_sepa_amount'], 2, ',', '.') }} EUR</p>
                            <p class="text-xs text-blue-500 dark:text-blue-400 mt-1">SEPA-Lastschrift</p>
                        </div>
                        <div class="bg-green-50 dark:bg-green-900/30 rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-green-900 dark:text-green-200">{{ number_format($totals['total_transfer_amount'], 2, ',', '.') }} EUR</p>
                            <p class="text-xs text-green-500 dark:text-green-400 mt-1">Überweisung</p>
                        </div>
                        <div class="bg-yellow-50 dark:bg-yellow-900/30 rounded-lg p-4 text-center">
                            <p class="text-2xl font-bold text-yellow-900 dark:text-yellow-200">{{ number_format($totals['total_cash_amount'], 2, ',', '.') }} EUR</p>
                            <p class="text-xs text-yellow-500 dark:text-yellow-400 mt-1">Bar</p>
                        </div>
                    </div>
                </div>
            </div>
            @endif

            <!-- Line item preview -->
            @if ($preview && !empty($preview['members']))
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Vorschau ({{ count($preview['members']) }} Mitglieder)</h3>
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mitglied</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Positionen</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Zahlungsart</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Betrag</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($preview['members'] as $memberData)
                                <tr>
                                    <td class="px-6 py-4 text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ $memberData['member']->full_name }}
                                        <p class="text-xs text-gray-500 dark:text-gray-400">{{ $memberData['member']->member_number }}</p>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        @foreach ($memberData['items'] as $item)
                                            <div>{{ $item['description'] }} ({{ number_format($item['amount'], 2, ',', '.') }} EUR)</div>
                                        @endforeach
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        @switch($memberData['payment_method'])
                                            @case('sepa_debit') SEPA-Lastschrift @break
                                            @case('bank_transfer') Überweisung @break
                                            @case('cash') Bar @break
                                        @endswitch
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-medium text-gray-900 dark:text-gray-100">
                                        {{ number_format($memberData['total_amount'], 2, ',', '.') }} EUR
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- Invoices (after execution) -->
            @if ($billingRun->status === 'executed' && $billingRun->invoices->count() > 0)
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Rechnungen ({{ $billingRun->invoices->count() }})</h3>
                        <a href="{{ route('billing-runs.invoices', $billingRun) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 text-sm">Alle anzeigen</a>
                    </div>
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nr.</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Mitglied</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Zahlungsart</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Betrag</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($billingRun->invoices->take(10) as $invoice)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        <a href="{{ route('billing-runs.invoice-detail', [$billingRun, $invoice]) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                            {{ $invoice->invoice_number }}
                                        </a>
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-gray-100">
                                        {{ $invoice->member->full_name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $invoice->payment_method_label }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @switch($invoice->status)
                                            @case('open')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 dark:bg-yellow-900/50 text-yellow-800 dark:text-yellow-300">Offen</span>
                                                @break
                                            @case('paid')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-300">Bezahlt</span>
                                                @break
                                            @case('overdue')
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300">Überfällig</span>
                                                @break
                                            @default
                                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300">{{ $invoice->status_label }}</span>
                                        @endswitch
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-right font-medium text-gray-900 dark:text-gray-100">
                                        {{ number_format((float) $invoice->total_amount, 2, ',', '.') }} EUR
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
            @endif

            <!-- SEPA exports -->
            @if ($billingRun->status === 'executed' && $billingRun->sepaExports->count() > 0)
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">SEPA-Exporte</h3>
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Datei</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Einzugsdatum</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Transaktionen</th>
                                <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Betrag</th>
                                <th class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($billingRun->sepaExports as $export)
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900 dark:text-gray-100">{{ $export->file_name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ $export->collection_date->format('d.m.Y') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ $export->transaction_count }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-blue-100 dark:bg-blue-900/50 text-blue-800 dark:text-blue-300">{{ $export->status_label }}</span>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-medium text-gray-900 dark:text-gray-100">{{ number_format((float) $export->total_amount, 2, ',', '.') }} EUR</td>
                                    <td class="px-6 py-4 text-right text-sm font-medium">
                                        <a href="{{ route('sepa-exports.show', $export) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 mr-3">Details</a>
                                        <a href="{{ route('sepa-exports.download', $export) }}" class="text-green-600 hover:text-green-900">Download</a>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
</x-app-layout>
