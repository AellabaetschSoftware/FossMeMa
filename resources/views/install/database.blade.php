<x-installer-layout current="database">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Datenbank</h1>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Tragen Sie die Zugangsdaten einer MySQL- oder MariaDB-Datenbank ein. Sie finden sie in der Verwaltung Ihres Hosters. Die Datenbank darf auch Tabellen anderer Anwendungen enthalten: alle Tabellen von FossMeMa beginnen mit „{{ config('installer.table_prefix') }}“.
    </p>

    @if ($errors->any())
        <div class="mt-4 border border-red-400 bg-red-100 px-4 py-3 text-sm text-red-700 dark:border-red-600 dark:bg-red-900/50 dark:text-red-300" role="alert">
            <ul class="list-inside list-disc">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('install.database.store') }}" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        @csrf
        <div class="sm:col-span-2">
            <label for="host" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Server *</label>
            <input type="text" name="host" id="host" value="{{ old('host', 'localhost') }}" required
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
        </div>
        <div>
            <label for="port" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Port *</label>
            <input type="number" name="port" id="port" value="{{ old('port', $port) }}" required min="1" max="65535"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
        </div>
        <div class="sm:col-span-3">
            <label for="database" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Datenbankname *</label>
            <input type="text" name="database" id="database" value="{{ old('database') }}" required
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
        </div>
        <div class="sm:col-span-3 sm:grid sm:grid-cols-2 sm:gap-4">
            <div>
                <label for="username" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Benutzername *</label>
                <input type="text" name="username" id="username" value="{{ old('username') }}" required autocomplete="off"
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            </div>
            <div class="mt-4 sm:mt-0">
                <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Passwort</label>
                <input type="password" name="password" id="password" autocomplete="off"
                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            </div>
        </div>
        <div class="sm:col-span-3 flex justify-end">
            <x-button variant="primary" type="submit">Datenbank einrichten</x-button>
        </div>
    </form>
</x-installer-layout>
