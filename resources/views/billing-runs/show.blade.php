<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Abrechnungslauf: {{ $billingRun->name }}
            </h1>
            <x-button variant="secondary" href="{{ route('billing-runs.index') }}">
                Zurück
            </x-button>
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

            @if (!empty($missingSepaData) && $billingRun->status !== 'cancelled')
                <div class="mb-4 bg-amber-100 dark:bg-amber-900/50 border border-amber-400 dark:border-amber-600 text-amber-800 dark:text-amber-200 px-4 py-3 rounded-sm">
                    <div class="flex">
                        <div class="shrink-0">
                            <svg class="h-5 w-5 text-amber-400" viewBox="0 0 20 20" fill="currentColor">
                                <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                            </svg>
                        </div>
                        <div class="ml-3">
                            <h3 class="text-sm font-medium">SEPA-Abrechnung nicht möglich</h3>
                            <p class="mt-1 text-sm">
                                Folgende Pflichtdaten für die SEPA-Abrechnung fehlen in den
                                @can('club.edit')
                                    <a href="{{ route('club.edit') }}" class="font-medium underline hover:text-amber-900">Vereinsdaten</a>:
                                @else
                                    Vereinsdaten (bitte beim Vorstand ergänzen lassen):
                                @endcan
                                <strong>{{ implode(', ', $missingSepaData) }}</strong>
                            </p>
                        </div>
                    </div>
                </div>
            @endif

            <!-- Status workflow -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
                                <div class="flex items-center justify-center w-8 h-8 rounded-full {{ $isDone ? 'bg-green-500 text-white' : ($isActive ? 'bg-brand-600 text-white' : 'bg-gray-200 dark:bg-gray-600 text-gray-500 dark:text-gray-400') }}">
                                    @if ($isDone)
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                    @else
                                        {{ $index + 1 }}
                                    @endif
                                </div>
                                <span class="ml-2 text-sm {{ $isActive ? 'font-bold text-brand-600 dark:text-brand-400' : ($isDone ? 'hidden text-green-600 dark:text-green-400 sm:inline' : 'hidden text-gray-500 dark:text-gray-400 sm:inline') }}">{{ $label }}</span>
                            </div>
                            @if (!$loop->last)
                                <div class="h-0.5 min-w-3 flex-1 {{ $isDone ? 'bg-green-500' : 'bg-gray-200 dark:bg-gray-600' }}"></div>
                            @endif
                        @endforeach

                        @if ($billingRun->status === 'cancelled')
                            <div class="ml-4">
                                <span class="inline-flex items-center px-3 py-1 text-sm font-medium bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300">Storniert</span>
                            </div>
                        @endif
                    </div>

                    <!-- Action buttons -->
                    <div class="mt-6 flex space-x-3">
                        @if ($billingRun->status === 'draft')
                            @can('billing.run')
                            <form method="POST" action="{{ route('billing-runs.preview', $billingRun) }}">
                                @csrf
                                <x-button variant="primary" type="submit">
                                    Vorschau generieren
                                </x-button>
                            </form>
                            @endcan
                        @endif

                        @if ($billingRun->status === 'preview')
                            @can('billing.confirm')
                            <form method="POST" action="{{ route('billing-runs.confirm', $billingRun) }}" onsubmit="return confirm('Abrechnungslauf wirklich bestätigen?')">
                                @csrf
                                <x-button variant="primary" type="submit">
                                    Bestätigen
                                </x-button>
                            </form>
                            @endcan
                        @endif

                        @if ($billingRun->status === 'confirmed')
                            @can('billing.run')
                            <form method="POST" action="{{ route('billing-runs.execute', $billingRun) }}" onsubmit="return confirm('Abrechnungslauf ausführen? Rechnungen werden erstellt und können nicht rückgängig gemacht werden.')">
                                @csrf
                                <x-button variant="success" type="submit">
                                    Ausführen
                                </x-button>
                            </form>
                            @endcan
                        @endif

                        @if ($billingRun->status === 'executed')
                            @can('billing.export')
                            <form method="POST" action="{{ route('billing-runs.sepa-export', $billingRun) }}">
                                @csrf
                                <x-button variant="primary" type="submit">
                                    SEPA-Export erstellen
                                </x-button>
                            </form>
                            @endcan
                        @endif

                        @if (!in_array($billingRun->status, ['executed', 'cancelled']))
                            @can('billing.run')
                            <form method="POST" action="{{ route('billing-runs.cancel', $billingRun) }}" onsubmit="return confirm('Abrechnungslauf wirklich stornieren?')">
                                @csrf
                                <x-button variant="danger" type="submit">
                                    Stornieren
                                </x-button>
                            </form>
                            @endcan
                        @endif
                    </div>
                </div>
            </div>

            <!-- Details -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Vorschau ({{ count($preview['members']) }} Mitglieder)</h3>
                    <div class="overflow-x-auto">
                    <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Mitglied</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Positionen</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Zahlungsart</th>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-300">Betrag</th>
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
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Rechnungen ({{ $billingRun->invoices->count() }})</h3>
                        <a href="{{ route('billing-runs.invoices', $billingRun) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300 text-sm">Alle anzeigen</a>
                    </div>
                    <div class="overflow-x-auto">
                    <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Nr.</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Mitglied</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Zahlungsart</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-300">Betrag</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($billingRun->invoices->take(10) as $invoice)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        <a href="{{ route('billing-runs.invoice-detail', [$billingRun, $invoice]) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">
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
                                                <x-badge color="yellow">Offen</x-badge>
                                                @break
                                            @case('paid')
                                                <x-badge color="green">Bezahlt</x-badge>
                                                @break
                                            @case('overdue')
                                                <x-badge color="red">Überfällig</x-badge>
                                                @break
                                            @default
                                                <x-badge color="gray">{{ $invoice->status_label }}</x-badge>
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
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">SEPA-Exporte</h3>
                    <div class="overflow-x-auto">
                    <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Datei</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Einzugsdatum</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Transaktionen</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-300">Betrag</th>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-300">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @foreach ($billingRun->sepaExports as $export)
                                <tr>
                                    <td class="px-6 py-4 text-sm text-gray-900 dark:text-gray-100">{{ $export->file_name }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ $export->collection_date->format('d.m.Y') }}</td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">{{ $export->transaction_count }}</td>
                                    <td class="px-6 py-4 text-sm">
                                        <x-badge color="blue">{{ $export->status_label }}</x-badge>
                                    </td>
                                    <td class="px-6 py-4 text-sm text-right font-medium text-gray-900 dark:text-gray-100">{{ number_format((float) $export->total_amount, 2, ',', '.') }} EUR</td>
                                    <td class="px-6 py-4 text-right text-sm font-medium">
                                        <a href="{{ route('sepa-exports.show', $export) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300 mr-3">Details</a>
                                        @can('billing.export')
                                            <a href="{{ route('sepa-exports.download', $export) }}" class="text-green-600 hover:text-green-900">Download</a>
                                        @endcan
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
