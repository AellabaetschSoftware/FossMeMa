<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Übersicht
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            {{-- Key figures --}}
            <dl class="mb-6 grid grid-cols-2 divide-x divide-y divide-gray-200 overflow-hidden rounded-md border border-gray-200 bg-white dark:divide-gray-700 dark:border-gray-700 dark:bg-gray-800 lg:grid-cols-4 lg:divide-y-0">
                <div class="px-6 py-5">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Aktive Mitglieder</dt>
                    <dd class="mt-1 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $totalMembers }}</dd>
                </div>
                <div class="px-6 py-5">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Neue Mitglieder {{ date('Y') }}</dt>
                    <dd class="mt-1 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $newMembersThisYear }}</dd>
                </div>
                <div class="px-6 py-5">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Austritte {{ date('Y') }}</dt>
                    <dd class="mt-1 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $exitedThisYear }}</dd>
                </div>
                <div class="px-6 py-5">
                    <dt class="text-sm text-gray-500 dark:text-gray-400">Abteilungen</dt>
                    <dd class="mt-1 text-3xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">{{ $totalDepartments }}</dd>
                </div>
            </dl>

            {{-- Charts --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitglieder-Entwicklung (12 Monate)</h3>
                    <div class="relative h-64">
                        <canvas id="memberGrowthChart" role="img" aria-label="Verlauf der aktiven Mitglieder in den letzten 12 Monaten" data-points="{{ json_encode($memberGrowth) }}"></canvas>
                    </div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitglieder nach Abteilung</h3>
                    <div class="relative h-64">
                        <canvas id="departmentChart" role="img" aria-label="Anzahl der Mitglieder je Abteilung" data-points="{{ json_encode($departmentDistribution) }}"></canvas>
                    </div>
                </div>
            </div>

            {{-- Financial overview & quick access --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                @can('billing.view')
                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Finanzen ({{ date('Y') }})</h3>
                    <dl class="space-y-3">
                        <div class="flex justify-between">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Abrechnungsläufe</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $billingRunsThisYear }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Abgerechneter Betrag</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ number_format($totalBilled, 2, ',', '.') }} EUR</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">SEPA-Einzüge</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ number_format($totalSepa, 2, ',', '.') }} EUR</dd>
                        </div>
                    </dl>
                </div>
                @endcan

                <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700 p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Schnellzugriff</h3>
                    <div class="space-y-4">
                        <div class="flex flex-wrap gap-3">
                            @can('members.create')
                            <x-button variant="primary" href="{{ route('members.create') }}">Mitglied anlegen</x-button>
                            @endcan
                            @can('billing.run')
                            <x-button variant="primary" href="{{ route('billing-runs.create') }}">Abrechnungslauf starten</x-button>
                            @endcan
                        </div>
                        <div class="flex flex-wrap gap-3">
                            @can('members.view')
                            <x-button variant="secondary" href="{{ route('members.index') }}">Mitglieder</x-button>
                            @endcan
                            @can('billing.view')
                            <x-button variant="secondary" href="{{ route('billing-runs.index') }}">Abrechnungsläufe</x-button>
                            @endcan
                            @can('one_time_fees.view')
                            <x-button variant="secondary" href="{{ route('one-time-fees.index') }}">Einmalige Gebühren</x-button>
                            @endcan
                        </div>
                    </div>
                </div>
            </div>

            {{-- Recent activity --}}
            @can('audit.view')
            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700 p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Letzte Aktivitäten</h3>
                    <a href="{{ route('audit-logs.index') }}" class="text-sm text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300">Alle anzeigen &rarr;</a>
                </div>
                @if($recentActivity->count() > 0)
                    <div class="space-y-3">
                        @foreach($recentActivity as $activity)
                            <div class="flex items-start space-x-3 text-sm">
                                <x-badge :color="$activity->action->badgeColor()">
                                    {{ $activity->action->label() }}
                                </x-badge>
                                <div class="flex-1 text-gray-600 dark:text-gray-400">
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ $activity->present()->actor() }}</span>
                                    {{ $activity->present()->summary() }}
                                </div>
                                <span class="text-xs text-gray-400 dark:text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $activity->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">Keine Aktivitäten vorhanden.</p>
                @endif
            </div>
            @endcan
        </div>
    </div>

    @push('scripts')
        @vite('resources/js/dashboard.js')
    @endpush
</x-app-layout>
