<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Protokolleintrag #{{ $log->id }}
            </h1>
            <x-button variant="secondary" href="{{ route('audit-logs.index') }}">Zurück zum Protokoll</x-button>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl px-4 sm:px-6 lg:px-8 space-y-6">
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Ereignis</h2>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Zeitpunkt</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $log->created_at->format('d.m.Y H:i:s') }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Aktion</dt>
                            <dd class="mt-1"><x-badge :color="$log->action->badgeColor()">{{ $log->action->label() }}</x-badge></dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Benutzer</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $log->present()->actor() }}
                                @if ($log->user)
                                    <span class="block text-xs text-gray-500 dark:text-gray-400">{{ $log->user->email }}</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Objekt</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">
                                {{ $log->present()->typeLabel() }}{{ $log->auditable_id ? ' #'.$log->auditable_id : '' }}
                                @if ($log->auditable_uuid)
                                    <span class="block break-all font-mono text-xs text-gray-500 dark:text-gray-400">{{ $log->auditable_uuid }}</span>
                                @endif
                            </dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Protokoll-ID</dt>
                            <dd class="mt-1 break-all font-mono text-xs text-gray-900 dark:text-gray-100">{{ $log->uuid }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Zusammenfassung</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $log->present()->actor() }} {{ $log->present()->summary() }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Herkunft der Anfrage</h2>
                    <dl class="grid grid-cols-1 gap-x-6 gap-y-4 sm:grid-cols-2">
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">IP-Adresse</dt>
                            <dd class="mt-1 font-mono text-sm text-gray-900 dark:text-gray-100">{{ $log->ip_address ?? 'Nicht erfasst' }}</dd>
                        </div>
                        <div>
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Browser und System</dt>
                            <dd class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $log->present()->client() }}</dd>
                        </div>
                        <div class="sm:col-span-2">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">User-Agent</dt>
                            <dd class="mt-1 wrap-break-word font-mono text-xs text-gray-700 dark:text-gray-300">{{ $log->user_agent ?? 'Nicht erfasst' }}</dd>
                        </div>
                    </dl>
                </div>
            </div>

            @php($changes = $log->present()->changes())
            @if ($changes)
                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                    <div class="p-6">
                        <h2 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">
                            {{ $log->action === \App\Enums\AuditAction::Updated ? 'Änderungen' : 'Daten' }}
                        </h2>
                        <div class="overflow-x-auto">
                            <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                                <thead>
                                    <tr>
                                        <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Feld</th>
                                        @if ($log->action === \App\Enums\AuditAction::Updated)
                                            <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Vorher</th>
                                            <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Nachher</th>
                                        @else
                                            <th scope="col" class="px-3 py-2 text-left text-xs font-medium text-gray-500 dark:text-gray-400">Wert</th>
                                        @endif
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @foreach ($changes as $change)
                                        <tr>
                                            <th scope="row" class="px-3 py-2 text-left text-sm font-medium text-gray-900 dark:text-gray-100 align-top">{{ $change['label'] }}</th>
                                            @if ($log->action === \App\Enums\AuditAction::Updated && ($change['added'] || $change['removed']))
                                                <td colspan="2" class="px-3 py-2 text-sm">
                                                    @foreach ($change['added'] as $item)
                                                        <div class="text-green-700 dark:text-green-400">+ {{ $item }}</div>
                                                    @endforeach
                                                    @foreach ($change['removed'] as $item)
                                                        <div class="text-red-700 dark:text-red-400">- {{ $item }}</div>
                                                    @endforeach
                                                </td>
                                            @elseif ($log->action === \App\Enums\AuditAction::Updated)
                                                <td class="px-3 py-2 text-sm text-red-700 dark:text-red-400 wrap-break-word">{{ $change['old'] ?? '–' }}</td>
                                                <td class="px-3 py-2 text-sm text-green-700 dark:text-green-400 wrap-break-word">{{ $change['new'] ?? '–' }}</td>
                                            @else
                                                <td class="px-3 py-2 text-sm text-gray-700 dark:text-gray-300 wrap-break-word">{{ $change['new'] ?? $change['old'] ?? '–' }}</td>
                                            @endif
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
