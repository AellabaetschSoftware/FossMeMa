<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Protokoll (Audit-Log)
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    {{-- Filter --}}
                    <form method="GET" action="{{ route('audit-logs.index') }}" class="mb-6 grid grid-cols-1 md:grid-cols-5 gap-4">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Aktion</label>
                            <select name="action" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">Alle</option>
                                @foreach(['created' => 'Erstellt', 'updated' => 'Bearbeitet', 'deleted' => 'Geloescht', 'exported' => 'Exportiert', 'login' => 'Anmeldung', 'logout' => 'Abmeldung'] as $value => $label)
                                    <option value="{{ $value }}" {{ request('action') === $value ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Objekttyp</label>
                            <select name="auditable_type" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">Alle</option>
                                @foreach($modelTypes as $type => $label)
                                    <option value="{{ $type }}" {{ request('auditable_type') === $type ? 'selected' : '' }}>{{ $label }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Benutzer</label>
                            <select name="user_id" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                                <option value="">Alle</option>
                                @foreach($users as $user)
                                    <option value="{{ $user->id }}" {{ request('user_id') == $user->id ? 'selected' : '' }}>{{ $user->name }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Von</label>
                            <input type="date" name="date_from" value="{{ request('date_from') }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                        </div>

                        <div class="flex items-end gap-2">
                            <div class="flex-1">
                                <label class="block text-sm font-medium text-gray-700 mb-1">Bis</label>
                                <input type="date" name="date_to" value="{{ request('date_to') }}" class="w-full border-gray-300 rounded-md shadow-sm text-sm">
                            </div>
                            <button type="submit" class="px-4 py-2 bg-indigo-600 text-white rounded-md hover:bg-indigo-700 text-sm">
                                Filtern
                            </button>
                            <a href="{{ route('audit-logs.index') }}" class="px-4 py-2 bg-gray-200 text-gray-700 rounded-md hover:bg-gray-300 text-sm">
                                Zuruecksetzen
                            </a>
                        </div>
                    </form>

                    {{-- Ergebnisse --}}
                    <div class="text-sm text-gray-500 mb-4">
                        {{ $logs->total() }} Eintraege gefunden
                    </div>

                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Zeitpunkt</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Benutzer</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aktion</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Objekttyp</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Objekt-ID</th>
                                    <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Aenderungen</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @forelse($logs as $log)
                                    <tr class="hover:bg-gray-50">
                                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                            {{ $log->created_at->format('d.m.Y H:i:s') }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-900 whitespace-nowrap">
                                            {{ $log->user?->name ?? 'System' }}
                                        </td>
                                        <td class="px-4 py-3 whitespace-nowrap">
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $log->action_color }}">
                                                {{ $log->action_label }}
                                            </span>
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                            {{ $log->auditable_type_label }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600 whitespace-nowrap">
                                            #{{ $log->auditable_id }}
                                        </td>
                                        <td class="px-4 py-3 text-sm text-gray-600">
                                            @if($log->action === 'updated' && $log->old_values && $log->new_values)
                                                <div class="max-w-md">
                                                    @foreach($log->new_values as $field => $newValue)
                                                        <div class="mb-1">
                                                            <span class="font-medium">{{ $field }}:</span>
                                                            <span class="text-red-600 line-through">{{ $log->old_values[$field] ?? '-' }}</span>
                                                            &rarr;
                                                            <span class="text-green-600">{{ $newValue ?? '-' }}</span>
                                                        </div>
                                                    @endforeach
                                                </div>
                                            @elseif($log->action === 'created' && $log->new_values)
                                                <div class="max-w-md text-green-600 truncate">
                                                    @php
                                                        $preview = collect($log->new_values)->take(3)->map(fn($v, $k) => "$k: $v")->implode(', ');
                                                    @endphp
                                                    {{ $preview }}
                                                    @if(count($log->new_values) > 3)
                                                        <span class="text-gray-400">... +{{ count($log->new_values) - 3 }} weitere</span>
                                                    @endif
                                                </div>
                                            @elseif($log->action === 'deleted' && $log->old_values)
                                                <div class="max-w-md text-red-600 truncate">
                                                    @php
                                                        $preview = collect($log->old_values)->take(3)->map(fn($v, $k) => "$k: $v")->implode(', ');
                                                    @endphp
                                                    {{ $preview }}
                                                </div>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">
                                            Keine Protokolleintraege gefunden.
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
