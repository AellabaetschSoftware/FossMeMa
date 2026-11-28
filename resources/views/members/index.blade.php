<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Mitglieder
            </h1>
            <div class="flex flex-wrap gap-2">
                @can('members.export')
                <x-button variant="secondary" href="{{ route('members.export', array_merge(request()->only(['search', 'status', 'department_id', 'billing_cycle']), ['format' => 'xlsx'])) }}">Excel-Export</x-button>
                <x-button variant="secondary" href="{{ route('members.export', array_merge(request()->only(['search', 'status', 'department_id', 'billing_cycle']), ['format' => 'csv'])) }}">CSV-Export</x-button>
                @endcan
                @can('members.create')
                <x-button variant="primary" href="{{ route('members.create') }}">
                    Neues Mitglied
                </x-button>
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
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

            <!-- Search and filter -->
            <div class="mb-6 bg-white dark:bg-gray-800 overflow-hidden shadow-xs sm:rounded-lg">
                <div class="p-4">
                    <form method="GET" action="{{ route('members.index') }}" class="flex flex-wrap gap-4 items-end">
                        <div class="flex-1 min-w-[200px]">
                            <label for="search" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Suche</label>
                            <input type="text" name="search" id="search" value="{{ request('search') }}" placeholder="Name, Mitgliedsnr., E-Mail..."
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                        </div>
                        <div>
                            <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status</label>
                            <select name="status" id="status"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                <option value="">Alle</option>
                                <option value="active" {{ request('status') === 'active' ? 'selected' : '' }}>Aktiv</option>
                                <option value="passive" {{ request('status') === 'passive' ? 'selected' : '' }}>Passiv</option>
                                <option value="exited" {{ request('status') === 'exited' ? 'selected' : '' }}>Ausgetreten</option>
                                <option value="deceased" {{ request('status') === 'deceased' ? 'selected' : '' }}>Verstorben</option>
                            </select>
                        </div>
                        <div>
                            <label for="department_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Abteilung</label>
                            <select name="department_id" id="department_id"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                <option value="">Alle</option>
                                @foreach ($departments as $dept)
                                    <option value="{{ $dept->id }}" {{ request('department_id') == $dept->id ? 'selected' : '' }}>{{ $dept->name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label for="billing_cycle" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Abrechnungszyklus</label>
                            <select name="billing_cycle" id="billing_cycle"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                <option value="">Alle</option>
                                <option value="monthly" {{ request('billing_cycle') === 'monthly' ? 'selected' : '' }}>Monatlich</option>
                                <option value="quarterly" {{ request('billing_cycle') === 'quarterly' ? 'selected' : '' }}>Quartalsweise</option>
                                <option value="halfyearly" {{ request('billing_cycle') === 'halfyearly' ? 'selected' : '' }}>Halbjährlich</option>
                                <option value="yearly" {{ request('billing_cycle') === 'yearly' ? 'selected' : '' }}>Jährlich</option>
                            </select>
                        </div>
                        <div class="flex space-x-2">
                            <x-button variant="primary" type="submit">
                                Filtern
                            </x-button>
                            <x-button variant="secondary" href="{{ route('members.index') }}">
                                Zurücksetzen
                            </x-button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xs sm:rounded-lg">
                <div class="p-6">
                    <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Nr.</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Abteilungen</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Eintritt</th>
                                <th scope="col" class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Zahlung</th>
                                <th scope="col" class="px-6 py-3 text-right text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($members as $member)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $member->member_number }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                        <a href="{{ route('members.show', $member) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300">
                                            {{ $member->last_name }}, {{ $member->first_name }}
                                        </a>
                                        @if ($member->email)
                                            <p class="text-xs text-gray-500 dark:text-gray-400">{{ $member->email }}</p>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 text-sm text-gray-500 dark:text-gray-400">
                                        @foreach ($member->departments as $dept)
                                            @if (!$dept->pivot->left_at)
                                                <x-badge color="blue" class="mr-1 mb-1">
                                                    {{ $dept->short_name ?? $dept->name }}
                                                </x-badge>
                                            @endif
                                        @endforeach
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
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
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $member->entry_date->format('d.m.Y') }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @if ($member->activePaymentDetail)
                                            @switch($member->activePaymentDetail->payment_method)
                                                @case('sepa_debit')
                                                    <span class="text-xs">SEPA-Lastschrift</span>
                                                    @break
                                                @case('bank_transfer')
                                                    <span class="text-xs">Überweisung</span>
                                                    @break
                                                @case('cash')
                                                    <span class="text-xs">Bar</span>
                                                    @break
                                            @endswitch
                                        @else
                                            <span class="text-xs text-red-500">Keine</span>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        <a href="{{ route('members.show', $member) }}" class="text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-gray-100 dark:text-gray-100 dark:hover:text-gray-200 mr-3">Details</a>

                                        @can('members.edit')
                                        <a href="{{ route('members.edit', $member) }}" class="text-indigo-600 dark:text-indigo-400 hover:text-indigo-900 dark:hover:text-indigo-300 mr-3">Bearbeiten</a>
                                        @endcan

                                        @can('members.delete')
                                        <form method="POST" action="{{ route('members.destroy', $member) }}" class="inline" onsubmit="return confirm('Mitglied wirklich löschen?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">Löschen</button>
                                        </form>
                                        @endcan
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Keine Mitglieder gefunden.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>

                    <div class="mt-4">
                        {{ $members->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
