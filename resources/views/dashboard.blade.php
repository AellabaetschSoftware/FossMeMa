<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 leading-tight">
            Dashboard
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6 text-gray-900">
                    <h3 class="text-lg font-medium mb-4">Willkommen bei FossMeMa</h3>
                    <p class="text-gray-600 mb-6">Die freie Open-Source Mitgliederverwaltung fuer Vereine.</p>

                    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                        @can('club.edit')
                        <a href="{{ route('club.edit') }}" class="block p-6 bg-indigo-50 rounded-lg hover:bg-indigo-100 transition">
                            <h4 class="font-semibold text-indigo-900">Vereinsdaten</h4>
                            <p class="text-sm text-indigo-700 mt-1">Stammdaten des Vereins verwalten</p>
                        </a>
                        @endcan

                        @can('users.view')
                        <a href="{{ route('users.index') }}" class="block p-6 bg-green-50 rounded-lg hover:bg-green-100 transition">
                            <h4 class="font-semibold text-green-900">Benutzer</h4>
                            <p class="text-sm text-green-700 mt-1">Benutzer und Zugaenge verwalten</p>
                        </a>
                        @endcan

                        @can('users.view')
                        <a href="{{ route('roles.index') }}" class="block p-6 bg-purple-50 rounded-lg hover:bg-purple-100 transition">
                            <h4 class="font-semibold text-purple-900">Rollen</h4>
                            <p class="text-sm text-purple-700 mt-1">Rollen und Berechtigungen konfigurieren</p>
                        </a>
                        @endcan

                        @can('members.view')
                        <a href="{{ route('members.index') }}" class="block p-6 bg-orange-50 rounded-lg hover:bg-orange-100 transition">
                            <h4 class="font-semibold text-orange-900">Mitglieder</h4>
                            <p class="text-sm text-orange-700 mt-1">Mitglieder verwalten, suchen und filtern</p>
                        </a>
                        @endcan

                        @can('departments.view')
                        <a href="{{ route('departments.index') }}" class="block p-6 bg-teal-50 rounded-lg hover:bg-teal-100 transition">
                            <h4 class="font-semibold text-teal-900">Abteilungen</h4>
                            <p class="text-sm text-teal-700 mt-1">Abteilungen und Beitragsstrukturen verwalten</p>
                        </a>
                        @endcan

                        @can('billing.view')
                        <a href="{{ route('billing-runs.index') }}" class="block p-6 bg-rose-50 rounded-lg hover:bg-rose-100 transition">
                            <h4 class="font-semibold text-rose-900">Abrechnung</h4>
                            <p class="text-sm text-rose-700 mt-1">Abrechnungslaeufe, Rechnungen und SEPA-Exporte</p>
                        </a>
                        @endcan

                        @can('one_time_fees.view')
                        <a href="{{ route('one-time-fees.index') }}" class="block p-6 bg-amber-50 rounded-lg hover:bg-amber-100 transition">
                            <h4 class="font-semibold text-amber-900">Einmalige Gebuehren</h4>
                            <p class="text-sm text-amber-700 mt-1">Einmalige Gebuehren verwalten</p>
                        </a>
                        @endcan
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
