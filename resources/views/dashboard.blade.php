<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            {{-- Statistik-Karten --}}
            <div class="grid grid-cols-1 md:grid-cols-4 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Aktive Mitglieder</div>
                    <div class="text-3xl font-bold text-indigo-600 dark:text-indigo-400 mt-1">{{ $totalMembers }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Neue Mitglieder ({{ date('Y') }})</div>
                    <div class="text-3xl font-bold text-green-600 dark:text-green-400 mt-1">{{ $newMembersThisYear }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Austritte ({{ date('Y') }})</div>
                    <div class="text-3xl font-bold text-red-600 dark:text-red-400 mt-1">{{ $exitedThisYear }}</div>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <div class="text-sm font-medium text-gray-500 dark:text-gray-400">Abteilungen</div>
                    <div class="text-3xl font-bold text-teal-600 dark:text-teal-400 mt-1">{{ $totalDepartments }}</div>
                </div>
            </div>

            {{-- Charts --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitglieder-Entwicklung (12 Monate)</h3>
                    <canvas id="memberGrowthChart" height="200"></canvas>
                </div>
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitglieder nach Abteilung</h3>
                    <canvas id="departmentChart" height="200"></canvas>
                </div>
            </div>

            {{-- Finanz-Uebersicht & Schnellzugriff --}}
            <div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-8">
                @can('billing.view')
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Finanzen ({{ date('Y') }})</h3>
                    <dl class="space-y-3">
                        <div class="flex justify-between">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Abrechnungslaeufe</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ $billingRunsThisYear }}</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">Abgerechneter Betrag</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ number_format($totalBilled, 2, ',', '.') }} EUR</dd>
                        </div>
                        <div class="flex justify-between">
                            <dt class="text-sm text-gray-500 dark:text-gray-400">SEPA-Einzuege</dt>
                            <dd class="text-sm font-medium text-gray-900 dark:text-gray-100">{{ number_format($totalSepa, 2, ',', '.') }} EUR</dd>
                        </div>
                    </dl>
                </div>
                @endcan

                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Schnellzugriff</h3>
                    <div class="grid grid-cols-2 gap-3">
                        @can('members.create')
                        <a href="{{ route('members.create') }}" class="block p-3 bg-indigo-50 dark:bg-indigo-900/50 rounded-lg hover:bg-indigo-100 dark:hover:bg-indigo-900 transition text-sm text-indigo-700 dark:text-indigo-300 font-medium">
                            + Neues Mitglied
                        </a>
                        @endcan
                        @can('billing.run')
                        <a href="{{ route('billing-runs.create') }}" class="block p-3 bg-rose-50 dark:bg-rose-900/50 rounded-lg hover:bg-rose-100 dark:hover:bg-rose-900 transition text-sm text-rose-700 dark:text-rose-300 font-medium">
                            + Neuer Abrechnungslauf
                        </a>
                        @endcan
                        @can('members.view')
                        <a href="{{ route('members.index') }}" class="block p-3 bg-orange-50 dark:bg-orange-900/50 rounded-lg hover:bg-orange-100 dark:hover:bg-orange-900 transition text-sm text-orange-700 dark:text-orange-300 font-medium">
                            Mitglieder anzeigen
                        </a>
                        @endcan
                        @can('billing.view')
                        <a href="{{ route('billing-runs.index') }}" class="block p-3 bg-green-50 dark:bg-green-900/50 rounded-lg hover:bg-green-100 dark:hover:bg-green-900 transition text-sm text-green-700 dark:text-green-300 font-medium">
                            Abrechnungen anzeigen
                        </a>
                        @endcan
                        @can('one_time_fees.view')
                        <a href="{{ route('one-time-fees.index') }}" class="block p-3 bg-amber-50 dark:bg-amber-900/50 rounded-lg hover:bg-amber-100 dark:hover:bg-amber-900 transition text-sm text-amber-700 dark:text-amber-300 font-medium">
                            Einmalige Gebuehren
                        </a>
                        @endcan
                    </div>
                </div>
            </div>

            {{-- Letzte Aktivitaeten --}}
            @can('audit.view')
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg p-6">
                <div class="flex justify-between items-center mb-4">
                    <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100">Letzte Aktivitaeten</h3>
                    <a href="{{ route('audit-logs.index') }}" class="text-sm text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">Alle anzeigen &rarr;</a>
                </div>
                @if($recentActivity->count() > 0)
                    <div class="space-y-3">
                        @foreach($recentActivity as $activity)
                            <div class="flex items-start space-x-3 text-sm">
                                <span class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium {{ $activity->action_color }} whitespace-nowrap">
                                    {{ $activity->action_label }}
                                </span>
                                <div class="flex-1 text-gray-600 dark:text-gray-400">
                                    <span class="font-medium text-gray-900 dark:text-gray-100">{{ $activity->user?->name ?? 'System' }}</span>
                                    hat
                                    <span class="font-medium">{{ $activity->auditable_type_label }} #{{ $activity->auditable_id }}</span>
                                    {{ $activity->action === 'created' ? 'erstellt' : ($activity->action === 'updated' ? 'bearbeitet' : ($activity->action === 'deleted' ? 'geloescht' : $activity->action_label)) }}
                                </div>
                                <span class="text-xs text-gray-400 dark:text-gray-500 dark:text-gray-400 whitespace-nowrap">{{ $activity->created_at->diffForHumans() }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm text-gray-500 dark:text-gray-400">Keine Aktivitaeten vorhanden.</p>
                @endif
            </div>
            @endcan
        </div>
    </div>

    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.7/dist/chart.umd.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const memberData = @json($memberGrowth);
            new Chart(document.getElementById('memberGrowthChart'), {
                type: 'line',
                data: {
                    labels: memberData.map(d => d.label),
                    datasets: [{
                        label: 'Aktive Mitglieder',
                        data: memberData.map(d => d.count),
                        borderColor: 'rgb(79, 70, 229)',
                        backgroundColor: 'rgba(79, 70, 229, 0.1)',
                        fill: true,
                        tension: 0.3,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } },
                        x: { ticks: { maxRotation: 45 } }
                    }
                }
            });

            const deptData = @json($departmentDistribution);
            const colors = [
                'rgb(79, 70, 229)', 'rgb(16, 185, 129)', 'rgb(245, 158, 11)',
                'rgb(239, 68, 68)', 'rgb(14, 165, 233)', 'rgb(168, 85, 247)',
                'rgb(236, 72, 153)', 'rgb(20, 184, 166)', 'rgb(251, 146, 60)',
                'rgb(139, 92, 246)'
            ];
            new Chart(document.getElementById('departmentChart'), {
                type: 'bar',
                data: {
                    labels: deptData.map(d => d.name),
                    datasets: [{
                        label: 'Mitglieder',
                        data: deptData.map(d => d.count),
                        backgroundColor: deptData.map((_, i) => colors[i % colors.length] + '80'),
                        borderColor: deptData.map((_, i) => colors[i % colors.length]),
                        borderWidth: 1,
                    }]
                },
                options: {
                    responsive: true,
                    plugins: { legend: { display: false } },
                    scales: {
                        y: { beginAtZero: true, ticks: { precision: 0 } }
                    }
                }
            });
        });
    </script>
    @endpush
</x-app-layout>
