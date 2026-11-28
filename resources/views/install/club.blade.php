<x-installer-layout current="club">
    <h1 class="text-xl font-semibold text-gray-900 dark:text-gray-100">Ihr Verein</h1>
    <p class="mt-2 text-sm text-gray-600 dark:text-gray-300">
        Nur der Name ist nötig. Alles andere können Sie später unter "Vereinsdaten" ergänzen, bevor Sie die erste Abrechnung machen.
    </p>

    <form method="POST" action="{{ route('install.club.store') }}" class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
        @csrf
        <div class="sm:col-span-2">
            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Vereinsname (offiziell) *</label>
            <input type="text" name="name" id="name" value="{{ old('name', $club->name) }}" required
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="short_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kurzname</label>
            <input type="text" name="short_name" id="short_name" value="{{ old('short_name', $club->short_name) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('short_name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="account_holder" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kontoinhaber</label>
            <input type="text" name="account_holder" id="account_holder" value="{{ old('account_holder', $club->account_holder) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('account_holder') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="street" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Straße</label>
            <input type="text" name="street" id="street" value="{{ old('street', $club->street) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('street') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="house_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Hausnummer</label>
            <input type="text" name="house_number" id="house_number" value="{{ old('house_number', $club->house_number) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('house_number') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="zip_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">PLZ</label>
            <input type="text" name="zip_code" id="zip_code" value="{{ old('zip_code', $club->zip_code) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('zip_code') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ort</label>
            <input type="text" name="city" id="city" value="{{ old('city', $club->city) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('city') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Land (2 Buchstaben)</label>
            <input type="text" name="country" id="country" value="{{ old('country', $club->country) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('country') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-2">
            <label for="iban" class="block text-sm font-medium text-gray-700 dark:text-gray-300">IBAN</label>
            <input type="text" name="iban" id="iban" value="{{ old('iban', $club->iban) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('iban') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div>
            <label for="bic" class="block text-sm font-medium text-gray-700 dark:text-gray-300">BIC</label>
            <input type="text" name="bic" id="bic" value="{{ old('bic', $club->bic) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('bic') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-3">
            <label for="creditor_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gläubiger-ID (für SEPA-Lastschriften)</label>
            <input type="text" name="creditor_id" id="creditor_id" value="{{ old('creditor_id', $club->creditor_id) }}"
                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-xs focus:border-brand-500 dark:focus:border-brand-400 focus:ring-brand-500 dark:focus:ring-brand-400 sm:text-sm">
            @error('creditor_id') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
        </div>
        <div class="sm:col-span-3 flex justify-end">
            <x-button variant="primary" type="submit">Weiter</x-button>
        </div>
    </form>
</x-installer-layout>
