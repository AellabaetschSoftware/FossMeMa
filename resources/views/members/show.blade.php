<x-app-layout>
    <x-slot name="header">
        <div class="flex justify-between items-center">
            <h2 class="font-semibold text-xl text-gray-800 leading-tight">
                Mitglied: {{ $member->full_name }}
            </h2>
            <div class="flex space-x-3">
                <a href="{{ route('members.index') }}" class="inline-flex items-center px-4 py-2 bg-white border border-gray-300 rounded-md font-semibold text-xs text-gray-700 uppercase tracking-widest shadow-sm hover:bg-gray-50 transition ease-in-out duration-150">
                    Zurueck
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
                <div class="mb-4 bg-green-100 border border-green-400 text-green-700 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <!-- Persoenliche Daten -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Persoenliche Daten</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Mitgliedsnummer</dt>
                            <dd class="text-sm text-gray-900">{{ $member->member_number }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Name</dt>
                            <dd class="text-sm text-gray-900">
                                {{ $member->salutation }} {{ $member->full_name }}
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Geburtsdatum</dt>
                            <dd class="text-sm text-gray-900">{{ $member->date_of_birth?->format('d.m.Y') ?? '-' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Geschlecht</dt>
                            <dd class="text-sm text-gray-900">
                                @switch($member->gender)
                                    @case('m') Maennlich @break
                                    @case('f') Weiblich @break
                                    @case('d') Divers @break
                                    @default -
                                @endswitch
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Adresse & Kontakt -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Adresse & Kontakt</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Adresse</dt>
                            <dd class="text-sm text-gray-900">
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
                            <dt class="text-sm font-medium text-gray-500">Kontakt</dt>
                            <dd class="text-sm text-gray-900">
                                @if ($member->phone) Tel: {{ $member->phone }}<br> @endif
                                @if ($member->mobile) Mobil: {{ $member->mobile }}<br> @endif
                                @if ($member->email) E-Mail: {{ $member->email }} @endif
                                @if (!$member->phone && !$member->mobile && !$member->email) - @endif
                            </dd>
                        </div>
                    </dl>
                </div>
            </div>

            <!-- Mitgliedschaft -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Mitgliedschaft</h3>
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Status</dt>
                            <dd class="text-sm">
                                @switch($member->status)
                                    @case('active')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-green-100 text-green-800">Aktiv</span>
                                        @break
                                    @case('passive')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">Passiv</span>
                                        @break
                                    @case('exited')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-red-100 text-red-800">Ausgetreten</span>
                                        @break
                                    @case('deceased')
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">Verstorben</span>
                                        @break
                                @endswitch
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Eintrittsdatum</dt>
                            <dd class="text-sm text-gray-900">{{ $member->entry_date->format('d.m.Y') }}</dd>
                        </div>
                        @if ($member->exit_date)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Austrittsdatum</dt>
                            <dd class="text-sm text-gray-900">{{ $member->exit_date->format('d.m.Y') }}</dd>
                        </div>
                        @endif
                        @if ($member->exit_reason)
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Austrittsgrund</dt>
                            <dd class="text-sm text-gray-900">{{ $member->exit_reason }}</dd>
                        </div>
                        @endif
                        <div>
                            <dt class="text-sm font-medium text-gray-500">Abrechnungszyklus</dt>
                            <dd class="text-sm text-gray-900">
                                @switch($member->billing_cycle)
                                    @case('monthly') Monatlich @break
                                    @case('quarterly') Quartalsweise @break
                                    @case('halfyearly') Halbjaehrlich @break
                                    @case('yearly') Jaehrlich @break
                                @endswitch
                            </dd>
                        </div>
                    </dl>
                    @if ($member->notes)
                    <div class="mt-4 pt-4 border-t">
                        <dt class="text-sm font-medium text-gray-500">Notizen</dt>
                        <dd class="text-sm text-gray-900 mt-1 whitespace-pre-line">{{ $member->notes }}</dd>
                    </div>
                    @endif
                </div>
            </div>

            <!-- Abteilungen -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Abteilungen</h3>
                    @if ($member->departments->count() > 0)
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Abteilung</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Beigetreten</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Ausgetreten</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($member->departments as $dept)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">{{ $dept->name }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ \Carbon\Carbon::parse($dept->pivot->joined_at)->format('d.m.Y') }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ $dept->pivot->left_at ? \Carbon\Carbon::parse($dept->pivot->left_at)->format('d.m.Y') : '-' }}</td>
                                        <td class="px-4 py-2 text-sm">
                                            @if ($dept->pivot->left_at)
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-red-100 text-red-800">Ausgetreten</span>
                                            @else
                                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium bg-green-100 text-green-800">Aktiv</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-sm text-gray-500">Keine Abteilungszuordnungen.</p>
                    @endif
                </div>
            </div>

            <!-- Zahlungsinformationen -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <h3 class="text-lg font-medium text-gray-900 mb-4">Zahlungsinformationen</h3>
                    @if ($member->activePaymentDetail)
                        @php $payment = $member->activePaymentDetail; @endphp
                        <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3">
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Zahlungsart</dt>
                                <dd class="text-sm text-gray-900">
                                    @switch($payment->payment_method)
                                        @case('sepa_debit') SEPA-Lastschrift @break
                                        @case('bank_transfer') Ueberweisung @break
                                        @case('cash') Bar @break
                                    @endswitch
                                </dd>
                            </div>
                            @if ($payment->payment_method !== 'cash')
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Kontoinhaber</dt>
                                <dd class="text-sm text-gray-900">{{ $payment->account_holder ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">IBAN</dt>
                                <dd class="text-sm text-gray-900">{{ $payment->masked_iban ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Bank</dt>
                                <dd class="text-sm text-gray-900">{{ $payment->bank_name ?? '-' }}</dd>
                            </div>
                            @endif
                            @if ($payment->payment_method === 'sepa_debit')
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Mandatsreferenz</dt>
                                <dd class="text-sm text-gray-900">{{ $payment->mandate_reference ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Mandatsdatum</dt>
                                <dd class="text-sm text-gray-900">{{ $payment->mandate_date?->format('d.m.Y') ?? '-' }}</dd>
                            </div>
                            <div>
                                <dt class="text-sm font-medium text-gray-500">Mandatsstatus</dt>
                                <dd class="text-sm text-gray-900">{{ $payment->mandate_status ? ucfirst($payment->mandate_status) : '-' }}</dd>
                            </div>
                            @endif
                        </dl>
                    @else
                        <p class="text-sm text-red-500">Keine aktiven Zahlungsinformationen hinterlegt.</p>
                    @endif
                </div>
            </div>

            <!-- Dokumente -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg mb-6">
                <div class="p-6">
                    <div class="flex justify-between items-center mb-4">
                        <h3 class="text-lg font-medium text-gray-900">Dokumente</h3>
                    </div>

                    @if ($member->documents->count() > 0)
                        <table class="min-w-full divide-y divide-gray-200 mb-4">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Dateiname</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Beschreibung</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Groesse</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Hochgeladen</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Aktionen</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200">
                                @foreach ($member->documents as $doc)
                                    <tr>
                                        <td class="px-4 py-2 text-sm text-gray-900">
                                            {{ $doc->file_name }}
                                        </td>
                                        <td class="px-4 py-2 text-sm text-gray-500">{{ $doc->description ?? '-' }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 whitespace-nowrap">{{ $doc->formatted_file_size }}</td>
                                        <td class="px-4 py-2 text-sm text-gray-500 whitespace-nowrap">
                                            {{ $doc->created_at->format('d.m.Y') }}
                                            <br><span class="text-xs">{{ $doc->uploader?->name }}</span>
                                        </td>
                                        <td class="px-4 py-2 text-sm whitespace-nowrap">
                                            <a href="{{ route('documents.download', $doc) }}" class="text-indigo-600 hover:text-indigo-900 mr-3">Download</a>
                                            @can('members.edit')
                                                <form method="POST" action="{{ route('documents.destroy', $doc) }}" class="inline" onsubmit="return confirm('Dokument wirklich loeschen?')">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-600 hover:text-red-900">Loeschen</button>
                                                </form>
                                            @endcan
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    @else
                        <p class="text-sm text-gray-500 mb-4">Keine Dokumente vorhanden.</p>
                    @endif

                    @can('members.edit')
                        <form method="POST" action="{{ route('members.documents.store', $member) }}" enctype="multipart/form-data" class="border-t pt-4 mt-4">
                            @csrf
                            <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Datei</label>
                                    <input type="file" name="file" required class="w-full text-sm text-gray-500 file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-indigo-50 file:text-indigo-700 hover:file:bg-indigo-100">
                                    @error('file') <p class="text-red-500 text-xs mt-1">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label class="block text-sm font-medium text-gray-700 mb-1">Beschreibung (optional)</label>
                                    <input type="text" name="description" class="w-full border-gray-300 rounded-md shadow-sm text-sm" placeholder="z.B. Beitrittserkaerung">
                                </div>
                                <div class="flex items-end">
                                    <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm">
                                        Hochladen
                                    </button>
                                </div>
                            </div>
                        </form>
                    @endcan
                </div>
            </div>

            <!-- Meta -->
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <dl class="grid grid-cols-1 md:grid-cols-2 gap-x-6 gap-y-3 text-xs text-gray-500">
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
