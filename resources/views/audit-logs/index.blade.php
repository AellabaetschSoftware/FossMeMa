<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Protokoll (Audit-Log)
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    {{-- Filter --}}
                    <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-5">
                        <div>
                            <label for="audit-action" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Aktion</label>
                            <select id="audit-action" name="action" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-xs text-sm">
                                <option value="">Alle</option>
                                @foreach(['created' => 'Erstellt', 'updated' => 'Bearbeitet', 'deleted' => 'Gelöscht', 'exported' => 'Exportiert', 'login' => 'Anmeldung', 'login_failed' => 'Anmeldung fehlgeschlagen', 'logout' => 'Abmeldung', 'pruned' => 'Bereinigt'] as $value => $label)
                                    <option value="{{ $value }}" {{ request('action') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="audit-type" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Objekttyp</label>
                            <select id="audit-type" name="auditable_type" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-xs text-sm">
                                <option value="">Alle</option>
                                @foreach($modelTypes as $type => $label)
                                    <option value="{{ $type }}" {{ request('auditable_type') === $type ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="audit-user" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Benutzer</label>
                            <select id="audit-user" name="user" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-xs text-sm">
                                <option value="">Alle</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->uuid }}" {{ request('user') === $user->uuid ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label for="audit-date-from" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Von</label>
                            <input type="date" id="audit-date-from" name="date_from" value="{{ request('date_from') }}" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-xs text-sm">
                        </div>

                        <div>
                            <label for="audit-date-to" class="block text-sm font-medium text-gray-700 dark:text-gray-300 mb-1">Bis</label>
                            <input type="date" id="audit-date-to" name="date_to" value="{{ request('date_to') }}" class="w-full border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 rounded-md shadow-xs text-sm">
                        </div>

                        <div class="flex flex-wrap items-center gap-2 sm:col-span-2 lg:col-span-5">
                            <x-button variant="primary" type="submit">
                                Filtern
                            </x-button>
                            <x-button variant="secondary" href="{{ route('audit-logs.index') }}">
                                Zurücksetzen
                            </x-button>
                        </div>
                    </form>

                    {{-- Results --}}
                    <div class="text-sm text-gray-500 dark:text-gray-400 mb-4">
                        {{ $logs->total() }} Einträge gefunden
                    </div>

                    <div class="relative overflow-x-auto">
                        <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                            <thead class="bg-gray-50 dark:bg-gray-700">
                                <tr>
                                    <th scope="col" class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Zeitpunkt</th>
                                    <th scope="col" class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Benutzer</th>
                                    <th scope="col" class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Aktion</th>
                                    <th scope="col" class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Objekt</th>
                                    <th scope="col" class="hidden px-4 xl:table-cell py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">IP-Adresse</th>
                                    <th scope="col" class="px-4 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Änderungen</th>
                                    <th scope="col" class="px-4 py-3"><span class="sr-only">Details</span></th>
                                </tr>
                            </thead>
                            <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                                @forelse($logs as $log)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                            {{ $log->created_at->format('d.m.Y H:i:s') }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900 dark:text-gray-100 whitespace-nowrap">
                                            {{ $log->actor_label }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <x-badge :color="$log->action_color">
                                                {{ $log->action_label }}
                                            </x-badge>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400 whitespace-nowrap">
                                            {{ $log->auditable_type_label }}{{ $log->auditable_id ? ' #'.$log->auditable_id : '' }}
                                            @if ($log->auditable_uuid)
                                                <span class="block font-mono text-xs text-gray-500 dark:text-gray-500">{{ $log->auditable_uuid }}</span>
                                            @endif
                                        </td>
                                        <td class="hidden whitespace-nowrap px-4 py-3 font-mono text-xs text-gray-600 dark:text-gray-400 xl:table-cell">
                                            {{ $log->ip_address ?? '-' }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600 dark:text-gray-400">
                                            @php($changes = $log->changes)
                                            @forelse (array_slice($changes, 0, 3) as $change)
                                                <div class="max-w-md truncate">
                                                    <span class="font-medium">{{ $change['label'] }}:</span>
                                                    @if ($log->action === 'updated' && ($change['added'] || $change['removed']))
                                                        @foreach ($change['added'] as $item)<span class="text-green-600 dark:text-green-400">+ {{ $item }}</span>@endforeach
                                                        @foreach ($change['removed'] as $item)<span class="text-red-600 dark:text-red-400">- {{ $item }}</span>@endforeach
                                                    @elseif ($log->action === 'updated')
                                                        <span class="text-red-600 line-through dark:text-red-400">{{ $change['old'] ?? '-' }}</span>
                                                        &rarr;
                                                        <span class="text-green-600 dark:text-green-400">{{ $change['new'] ?? '-' }}</span>
                                                    @else
                                                        {{ $change['new'] ?? $change['old'] ?? '-' }}
                                                    @endif
                                                </div>
                                            @empty
                                                <span class="text-gray-400 dark:text-gray-500">-</span>
                                            @endforelse
                                            @if (count($changes) > 3)
                                                <span class="text-xs text-gray-400 dark:text-gray-500">+{{ count($changes) - 3 }} weitere</span>
                                            @endif
                                        </td>
                                        <td class="whitespace-nowrap px-4 py-3 text-right text-sm">
                                            <a href="{{ route('audit-logs.show', $log) }}" class="text-brand-600 hover:text-brand-900 dark:text-brand-400 dark:hover:text-brand-300" aria-label="Details zu Eintrag {{ $log->id }}">Details</a>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                                            Keine Protokolleinträge gefunden.
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <div class="mt-4">
                        {{ $logs->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
