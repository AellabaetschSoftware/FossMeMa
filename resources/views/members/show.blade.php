<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Mitglied: {{ $member->full_name }}
            </h1>
            <div class="flex flex-wrap gap-2">
                <x-button variant="secondary" href="{{ route('members.index') }}">
                    Zurück
                </x-button>
                @can('members.edit')
                <x-button variant="primary" href="{{ route('members.edit', $member) }}">
                    Bearbeiten
                </x-button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded-sm">
                    {{ session('success') }}
                </div>
            @endif

            {{-- Cards flow into two columns on wide screens --}}
            <div class="gap-6 xl:columns-2">
            <!-- Personal data -->
            <div class="mb-6 break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
            <div class="mb-6 break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
            <div class="mb-6 break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitgliedschaft</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500 dark:text-gray-400">Status</dt>
                            <dd class="text-sm">
                                @switch($member->status)
                                    @case('active')
                                        <x-badge color="green">Aktiv</x-badge>
                                        @break
                                    @case('passive')
                                        <x-badge color="yellow">Passiv</x-badge>
                                        @break
                                    @case('exited')
                                        <x-badge color="red">Ausgetreten</x-badge>
                                        @break
                                    @case('deceased')
                                        <x-badge color="gray">Verstorben</x-badge>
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
            <div class="mb-6 break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Abteilungen</h3>
                    @if ($member->departments->count() > 0)
                        <div class="overflow-x-auto">
                        <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Abteilung</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Beigetreten</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Ausgetreten</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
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
                                                <x-badge color="red">Ausgetreten</x-badge>
                                            @else
                                                <x-badge color="green">Aktiv</x-badge>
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
            <div class="mb-6 break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
            <div class="mb-6 break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Dokumente</h3>
                    </div>

                    @if ($member->documents->count() > 0)
                        <div class="overflow-x-auto">
                        <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700 mb-4">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Dateiname</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Beschreibung</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Größe</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Hochgeladen</th>
                                    <th scope="col" class="px-4 py-2 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Aktionen</th>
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
                                            <a href="{{ route('documents.download', $doc) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300 mr-3">Download</a>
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
                                    <input type="file" name="file" required class="w-full text-sm text-gray-500 dark:text-gray-400 file:mr-4 file:py-2 file:px-4 file:rounded-sm file:border-0 file:text-sm file:font-semibold file:bg-brand-50 file:text-brand-700 hover:file:bg-brand-100">
                                    @error('file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Beschreibung (optional)</label>
                                    <input type="text" name="description" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-xs text-sm" placeholder="z.B. Beitrittserklärung">
                                </div>
                                <div class="flex items-end">
                                    <x-button variant="primary" type="submit">
                                        Hochladen
                                    </x-button>
                                </div>
                            </div>
                        </form>
                    @endcan
                </div>
            </div>

            <!-- Meta -->
            <div class="break-inside-avoid bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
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
    </div>
</x-app-layout>
