<x-installer-layout current="admin">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Administrator</h1>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Dieses Konto verwaltet alles: Benutzer, Rollen und Einstellungen. Wählen Sie ein langes, einmaliges Passwort
        (mindestens 12 Zeichen mit Groß- und Kleinbuchstaben und einer Ziffer) und bewahren Sie es sicher auf.
    </p>

    <form method="POST" action="{{ route('install.admin.store') }}" class="mt-6 grid grid-cols-1 gap-4">
        @csrf
        <div>
            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Name *</label>
            <input type="text" name="name" id="name" value="{{ old('name') }}" required autocomplete="name"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">E-Mail-Adresse (Anmeldename) *</label>
            <input type="email" name="email" id="email" value="{{ old('email') }}" required autocomplete="username"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('email') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Passwort *</label>
            <input type="password" name="password" id="password" required autocomplete="new-password"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('password') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="password_confirmation" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Passwort wiederholen *</label>
            <input type="password" name="password_confirmation" id="password_confirmation" required autocomplete="new-password"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('password_confirmation') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="flex justify-end">
            <x-button variant="primary" type="submit">Einrichtung abschließen</x-button>
        </div>
    </form>
</x-installer-layout>
