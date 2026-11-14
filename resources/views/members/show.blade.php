<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Mitglied: {{ $member->full_name }}
            </h2>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('members.index') }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
                    Zurück
                </a>
                @can('members.edit')
                <a href="{{ route('members.edit', $member) }}" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition ease-in-out duration-150">
                    Bearbeiten
                </a>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Personal data -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Persönliche Daten</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Mitgliedsnummer</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $member->member_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Name</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">
                                {{ $member->salutation }} {{ $member->full_name }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Geburtsdatum</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $member->date_of_birth?->format('d.m.Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Geschlecht</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">
                                @switch($member->gender)
                                    @case('m') Männlich @break
                                    @case('f') Weiblich @break
                                    @case('d') Divers @break
                                    @default -
                                @endswitch
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Address & contact -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Adresse & Kontakt</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Adresse</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">
                                @if ($member->street)
                                    {{ $member->street }} {{ $member->house_number }}<br>
                                    {{ $member->zip_code }} {{ $member->city }}<br>
                                    {{ $member->country }}
                                @else
                                    -
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Kontakt</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">
                                @if ($member->phone) Tel: {{ $member->phone }}<br> @endif
                                @if ($member->mobile) Mobil: {{ $member->mobile }}<br> @endif
                                @if ($member->email) E-Mail: {{ $member->email }} @endif
                                @if (!$member->phone && !$member->mobile && !$member->email) - @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Membership -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitgliedschaft</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="text-sm">
                                @switch($member->status)
                                    @case('active')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-300">Aktiv</span>
                                        @break
                                    @case('passive')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 dark:bg-yellow-900/50 text-yellow-800 dark:text-yellow-300">Passiv</span>
                                        @break
                                    @case('exited')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300">Ausgetreten</span>
                                        @break
                                    @case('deceased')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 dark:bg-gray-700 text-gray-800 dark:text-gray-300">Verstorben</span>
                                        @break
                                @endswitch
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Eintrittsdatum</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $member->entry_date->format('d.m.Y') }}</dd>
                        </div>
                        @if ($member->exit_date)
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Austrittsdatum</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $member->exit_date->format('d.m.Y') }}</dd>
                        </div>
                        @endif
                        @if ($member->exit_reason)
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Austrittsgrund</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $member->exit_reason }}</dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Abrechnungszyklus</dt>
                            <dd class="text-sm text-gray-900 dark:text-gray-100">
                                @switch($member->billing_cycle)
                                    @case('monthly') Monatlich @break
                                    @case('quarterly') Quartalsweise @break
                                    @case('halfyearly') Halbjährlich @break
                                    @case('yearly') Jährlich @break
                                @endswitch
                            </dd>
                        </div>
                    </dl>
                    @if ($member->notes)
                    <div class="mt-4 pt-4 border-t dark:border-gray-700">
                        <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Notizen</dt>
                        <dd class="text-sm text-gray-900 dark:text-gray-100 mt-1 whitespace-pre-line">{{ $member->notes }}</dd>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Departments -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Abteilungen</h3>
                    @if ($member->departments->count() > 0)
                        <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Abteilung</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Beigetreten</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Ausgetreten</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($member->departments as $dept)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-gray-100">{{ $dept->name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ \Carbon\Carbon::parse($dept->pivot->joined_at)->format('d.m.Y') }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $dept->pivot->left_at ? \Carbon\Carbon::parse($dept->pivot->left_at)->format('d.m.Y') : '-' }}</td>
                                        <td class="px-4 py-2 text-sm">
                                            @if ($dept->pivot->left_at)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 dark:bg-red-900/50 text-red-800 dark:text-red-300">Ausgetreten</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 dark:bg-green-900/50 text-green-800 dark:text-green-300">Aktiv</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400">Keine Abteilungszuordnungen.</p>
                    @endif
                </div>
            </div>

            <!-- Payment details -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Zahlungsinformationen</h3>
                    @if ($member->activePaymentDetail)
                        @php $payment = $member->activePaymentDetail; @endphp
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Zahlungsart</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">
                                    @switch($payment->payment_method)
                                        @case('sepa_debit') SEPA-Lastschrift @break
                                        @case('bank_transfer') Überweisung @break
                                        @case('cash') Bar @break
                                    @endswitch
                                </dd>
                            </div>
                            @if ($payment->payment_method !== 'cash')
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Kontoinhaber</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $payment->account_holder ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">IBAN</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $payment->masked_iban ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Bank</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $payment->bank_name ?? '-' }}</dd>
                            </div>
                            @endif
                            @if ($payment->payment_method === 'sepa_debit')
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Mandatsreferenz</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $payment->mandate_reference ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Mandatsdatum</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $payment->mandate_date?->format('d.m.Y') ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Mandatsstatus</dt>
                                <dd class="text-sm text-gray-900 dark:text-gray-100">{{ $payment->mandate_status ? ucfirst($payment->mandate_status) : '-' }}</dd>
                            </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-red-500">Keine aktiven Zahlungsinformationen hinterlegt.</p>
                    @endif
                </div>
            </div>

            <!-- Documents -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Dokumente</h3>
                    </div>

                    @if ($member->documents->count() > 0)
                        <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700 mb-4">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Dateiname</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Beschreibung</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Größe</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Hochgeladen</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase">Aktionen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                @foreach ($member->documents as $doc)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900 dark:text-gray-100">
                                            {{ $doc->file_name }}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400">{{ $doc->description ?? '-' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $doc->formatted_file_size }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                            {{ $doc->created_at->format('d.m.Y') }}
                                            <br><span class="text-xs">{{ $doc->uploader?->name }}</span>
                                        </td>
                                        <td class="px-4 py-2 text-sm whitespace-nowrap">
                                            <a href="{{ route('documents.download', $doc) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 mr-3">Download</a>
                                            @can('members.edit')
                                                <form method="POST" action="{{ route('documents.destroy', $doc) }}" class="inline" onsubmit="return confirm('Dokument wirklich löschen?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">Löschen</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                        </div>
                    @else
                        <p class="text-sm text-gray-500 dark:text-gray-400 mb-4">Keine Dokumente vorhanden.</p>
                    @endif

                    @can('members.edit')
                        <form method="POST" action="{{ route('members.documents.store', $member) }}" enctype="multipart/form-data" class="border-t dark:border-gray-700 pt-4 mt-4">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Datei</label>
                                    <input type="file" name="file" required class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    @error('file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Beschreibung (optional)</label>
                                    <input type="text" name="description" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-sm text-sm" placeholder="z.B. Beitrittserklärung">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="px-4 py-2 bg-indigo-600 dark:bg-indigo-500 text-white rounded-md hover:bg-indigo-700 dark:hover:bg-indigo-600 text-sm">
                                        Hochladen
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endcan
                </div>
            </div>

            <!-- Meta -->
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-xs text-gray-500 dark:text-gray-400">
                        <div>
                            <dt class="font-medium">Erstellt von</dt>
                            <dd>{{ $member->creator?->name ?? 'System' }} am {{ $member->created_at?->format('d.m.Y H:i') }}</dd>
                        </div>
                        <div>
                            <dt class="font-medium">Zuletzt bearbeitet von</dt>
                            <dd>{{ $member->updater?->name ?? '-' }} am {{ $member->updated_at?->format('d.m.Y H:i') }}</dd>
                        </div>
                    </dl>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
