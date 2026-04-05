<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Vereinsstammdaten
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('club.update') }}">
                @csrf
                @method('PUT')

                {{-- Allgemein --}}
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Allgemeine Daten</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Vereinsname (offiziell) *</label>
                                <input type="text" name="name" id="name" value="{{ old('name', $club->name) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="short_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kurzname</label>
                                <input type="text" name="short_name" id="short_name" value="{{ old('short_name', $club->short_name) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="founding_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gruendungsdatum</label>
                                <input type="date" name="founding_date" id="founding_date" value="{{ old('founding_date', $club->founding_date?->format('Y-m-d')) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="registry_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Vereinsregisternummer</label>
                                <input type="text" name="registry_number" id="registry_number" value="{{ old('registry_number', $club->registry_number) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="registry_court" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Registergericht</label>
                                <input type="text" name="registry_court" id="registry_court" value="{{ old('registry_court', $club->registry_court) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="tax_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Steuernummer</label>
                                <input type="text" name="tax_number" id="tax_number" value="{{ old('tax_number', $club->tax_number) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Adresse --}}
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Adresse</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div class="md:col-span-1">
                                <label for="street" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Strasse</label>
                                <input type="text" name="street" id="street" value="{{ old('street', $club->street) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="house_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Hausnummer</label>
                                <input type="text" name="house_number" id="house_number" value="{{ old('house_number', $club->house_number) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="zip_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">PLZ</label>
                                <input type="text" name="zip_code" id="zip_code" value="{{ old('zip_code', $club->zip_code) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ort</label>
                                <input type="text" name="city" id="city" value="{{ old('city', $club->city) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="state" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bundesland</label>
                                <input type="text" name="state" id="state" value="{{ old('state', $club->state) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Land (ISO)</label>
                                <input type="text" name="country" id="country" value="{{ old('country', $club->country) }}" maxlength="2"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Kontakt --}}
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Kontaktdaten</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Telefon</label>
                                <input type="text" name="phone" id="phone" value="{{ old('phone', $club->phone) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="fax" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Fax</label>
                                <input type="text" name="fax" id="fax" value="{{ old('fax', $club->fax) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">E-Mail</label>
                                <input type="email" name="email" id="email" value="{{ old('email', $club->email) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="website" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Website</label>
                                <input type="text" name="website" id="website" value="{{ old('website', $club->website) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Verantwortliche Personen --}}
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Verantwortliche Personen</h3>
                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="chairman_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">1. Vorsitzende/r</label>
                                <input type="text" name="chairman_name" id="chairman_name" value="{{ old('chairman_name', $club->chairman_name) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="vice_chairman_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">2. Vorsitzende/r</label>
                                <input type="text" name="vice_chairman_name" id="vice_chairman_name" value="{{ old('vice_chairman_name', $club->vice_chairman_name) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="treasurer_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kassenwart</label>
                                <input type="text" name="treasurer_name" id="treasurer_name" value="{{ old('treasurer_name', $club->treasurer_name) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Bankverbindung --}}
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Bankverbindung</h3>
                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                            <div>
                                <label for="iban" class="block text-sm font-medium text-gray-700 dark:text-gray-300">IBAN</label>
                                <input type="text" name="iban" id="iban" value="{{ old('iban', $club->formatted_iban) }}" maxlength="42"
                                    placeholder="DE89 3704 0044 0532 0130 00"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                @error('iban') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                            </div>
                            <div>
                                <label for="bic" class="block text-sm font-medium text-gray-700 dark:text-gray-300">BIC</label>
                                <input type="text" name="bic" id="bic" value="{{ old('bic', $club->bic) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="bank_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bankname</label>
                                <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $club->bank_name) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="account_holder" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kontoinhaber</label>
                                <input type="text" name="account_holder" id="account_holder" value="{{ old('account_holder', $club->account_holder) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="creditor_id" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Glaeubiger-ID (SEPA)</label>
                                <input type="text" name="creditor_id" id="creditor_id" value="{{ old('creditor_id', $club->creditor_id) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <div class="flex justify-end">
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 focus:bg-indigo-700 active:bg-indigo-900 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 transition ease-in-out duration-150">
                        Speichern
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
