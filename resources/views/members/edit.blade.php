<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Mitglied bearbeiten: {{ $member->full_name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            @if ($errors->any())
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded">
                    <ul class="list-disc list-inside">
                        @foreach ($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <form method="POST" action="{{ route('members.update', $member) }}">
                @csrf
                @method('PUT')

                <!-- Persoenliche Daten -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Persoenliche Daten</h3>

                        <div class="mb-4">
                            <label class="block text-sm font-medium text-gray-500 dark:text-gray-400">Mitgliedsnummer</label>
                            <p class="mt-1 text-sm text-gray-900 dark:text-gray-100">{{ $member->member_number }}</p>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label for="salutation" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Anrede</label>
                                <select name="salutation" id="salutation"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    <option value="">--</option>
                                    <option value="Herr" {{ old('salutation', $member->salutation) === 'Herr' ? 'selected' : '' }}>Herr</option>
                                    <option value="Frau" {{ old('salutation', $member->salutation) === 'Frau' ? 'selected' : '' }}>Frau</option>
                                    <option value="Divers" {{ old('salutation', $member->salutation) === 'Divers' ? 'selected' : '' }}>Divers</option>
                                </select>
                            </div>
                            <div>
                                <label for="title" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Titel</label>
                                <input type="text" name="title" id="title" value="{{ old('title', $member->title) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="gender" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Geschlecht</label>
                                <select name="gender" id="gender"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    <option value="">--</option>
                                    <option value="m" {{ old('gender', $member->gender) === 'm' ? 'selected' : '' }}>Maennlich</option>
                                    <option value="f" {{ old('gender', $member->gender) === 'f' ? 'selected' : '' }}>Weiblich</option>
                                    <option value="d" {{ old('gender', $member->gender) === 'd' ? 'selected' : '' }}>Divers</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label for="first_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Vorname *</label>
                                <input type="text" name="first_name" id="first_name" value="{{ old('first_name', $member->first_name) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="last_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Nachname *</label>
                                <input type="text" name="last_name" id="last_name" value="{{ old('last_name', $member->last_name) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>

                        <div>
                            <label for="date_of_birth" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Geburtsdatum</label>
                            <input type="date" name="date_of_birth" id="date_of_birth" value="{{ old('date_of_birth', $member->date_of_birth?->format('Y-m-d')) }}"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                        </div>
                    </div>
                </div>

                <!-- Adresse -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Adresse</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div class="md:col-span-2">
                                <label for="street" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Strasse</label>
                                <input type="text" name="street" id="street" value="{{ old('street', $member->street) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="house_number" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Hausnummer</label>
                                <input type="text" name="house_number" id="house_number" value="{{ old('house_number', $member->house_number) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="zip_code" class="block text-sm font-medium text-gray-700 dark:text-gray-300">PLZ</label>
                                <input type="text" name="zip_code" id="zip_code" value="{{ old('zip_code', $member->zip_code) }}" maxlength="10"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="city" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Ort</label>
                                <input type="text" name="city" id="city" value="{{ old('city', $member->city) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="country" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Land</label>
                                <input type="text" name="country" id="country" value="{{ old('country', $member->country) }}" maxlength="2"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Kontakt -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Kontakt</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                            <div>
                                <label for="phone" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Telefon</label>
                                <input type="text" name="phone" id="phone" value="{{ old('phone', $member->phone) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="mobile" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mobil</label>
                                <input type="text" name="mobile" id="mobile" value="{{ old('mobile', $member->mobile) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="email" class="block text-sm font-medium text-gray-700 dark:text-gray-300">E-Mail</label>
                                <input type="email" name="email" id="email" value="{{ old('email', $member->email) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Mitgliedschaft -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Mitgliedschaft</h3>

                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                            <div>
                                <label for="entry_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Eintrittsdatum *</label>
                                <input type="date" name="entry_date" id="entry_date" value="{{ old('entry_date', $member->entry_date->format('Y-m-d')) }}" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="status" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Status *</label>
                                <select name="status" id="status" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    <option value="active" {{ old('status', $member->status) === 'active' ? 'selected' : '' }}>Aktiv</option>
                                    <option value="passive" {{ old('status', $member->status) === 'passive' ? 'selected' : '' }}>Passiv</option>
                                    <option value="exited" {{ old('status', $member->status) === 'exited' ? 'selected' : '' }}>Ausgetreten</option>
                                    <option value="deceased" {{ old('status', $member->status) === 'deceased' ? 'selected' : '' }}>Verstorben</option>
                                </select>
                            </div>
                            <div>
                                <label for="billing_cycle" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Abrechnungszyklus *</label>
                                <select name="billing_cycle" id="billing_cycle" required
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    <option value="monthly" {{ old('billing_cycle', $member->billing_cycle) === 'monthly' ? 'selected' : '' }}>Monatlich</option>
                                    <option value="quarterly" {{ old('billing_cycle', $member->billing_cycle) === 'quarterly' ? 'selected' : '' }}>Quartalsweise</option>
                                    <option value="halfyearly" {{ old('billing_cycle', $member->billing_cycle) === 'halfyearly' ? 'selected' : '' }}>Halbjaehrlich</option>
                                    <option value="yearly" {{ old('billing_cycle', $member->billing_cycle) === 'yearly' ? 'selected' : '' }}>Jaehrlich</option>
                                </select>
                            </div>
                        </div>

                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                            <div>
                                <label for="exit_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Austrittsdatum</label>
                                <input type="date" name="exit_date" id="exit_date" value="{{ old('exit_date', $member->exit_date?->format('Y-m-d')) }}"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                            <div>
                                <label for="exit_reason" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Austrittsgrund</label>
                                <input type="text" name="exit_reason" id="exit_reason" value="{{ old('exit_reason', $member->exit_reason) }}" maxlength="500"
                                    class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            </div>
                        </div>

                        <div>
                            <label for="notes" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Notizen</label>
                            <textarea name="notes" id="notes" rows="2"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">{{ old('notes', $member->notes) }}</textarea>
                        </div>
                    </div>
                </div>

                <!-- Zahlungsinformationen -->
                @php $payment = $member->activePaymentDetail; @endphp
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Zahlungsinformationen</h3>

                        <div class="mb-4">
                            <label for="payment_method" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Zahlungsart *</label>
                            <select name="payment_method" id="payment_method" required x-data x-on:change="$dispatch('payment-method-changed', $event.target.value)"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                <option value="sepa_debit" {{ old('payment_method', $payment?->payment_method) === 'sepa_debit' ? 'selected' : '' }}>SEPA-Lastschrift</option>
                                <option value="bank_transfer" {{ old('payment_method', $payment?->payment_method) === 'bank_transfer' ? 'selected' : '' }}>Ueberweisung</option>
                                <option value="cash" {{ old('payment_method', $payment?->payment_method) === 'cash' ? 'selected' : '' }}>Bar</option>
                            </select>
                        </div>

                        <div x-data="{ method: '{{ old('payment_method', $payment?->payment_method ?? 'sepa_debit') }}' }" x-on:payment-method-changed.window="method = $event.detail">
                            <div x-show="method !== 'cash'" class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                <div>
                                    <label for="account_holder" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Kontoinhaber</label>
                                    <input type="text" name="account_holder" id="account_holder" value="{{ old('account_holder', $payment?->account_holder) }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                                <div>
                                    <label for="bank_name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Bank</label>
                                    <input type="text" name="bank_name" id="bank_name" value="{{ old('bank_name', $payment?->bank_name) }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                                <div>
                                    <label for="iban" class="block text-sm font-medium text-gray-700 dark:text-gray-300">IBAN</label>
                                    <input type="text" name="iban" id="iban" value="{{ old('iban', $payment?->formatted_iban) }}" maxlength="42"
                                        placeholder="DE89 3704 0044 0532 0130 00"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                                <div>
                                    <label for="bic" class="block text-sm font-medium text-gray-700 dark:text-gray-300">BIC</label>
                                    <input type="text" name="bic" id="bic" value="{{ old('bic', $payment?->bic) }}" maxlength="11"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                            </div>

                            <div x-show="method === 'sepa_debit'" class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                <div>
                                    <label for="mandate_reference" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mandatsreferenz</label>
                                    <input type="text" name="mandate_reference" id="mandate_reference" value="{{ old('mandate_reference', $payment?->mandate_reference) }}" maxlength="35"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                                <div>
                                    <label for="mandate_date" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Mandatsdatum</label>
                                    <input type="date" name="mandate_date" id="mandate_date" value="{{ old('mandate_date', $payment?->mandate_date?->format('Y-m-d')) }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Abteilungen -->
                <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                    <div class="p-6" x-data="departmentManager()">
                        <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">Abteilungen</h3>

                        <template x-for="(entry, index) in entries" :key="index">
                            <div class="flex flex-wrap gap-4 items-end mb-4 p-4 bg-gray-50 dark:bg-gray-700 rounded-lg">
                                <div class="flex-1 min-w-[150px]">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Abteilung *</label>
                                    <select :name="'departments[' + index + '][department_id]'" x-model="entry.department_id" required
                                        x-on:change="updateFeeStructures(index)"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                        <option value="">-- Waehlen --</option>
                                        @foreach ($departments as $dept)
                                            <option value="{{ $dept->id }}">{{ $dept->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="flex-1 min-w-[150px]">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Beitragsstruktur *</label>
                                    <select :name="'departments[' + index + '][fee_structure_id]'" x-model="entry.fee_structure_id" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                        <option value="">-- Waehlen --</option>
                                        <template x-for="fs in getFeeStructures(entry.department_id)" :key="fs.id">
                                            <option :value="fs.id" x-text="fs.name" :selected="fs.id == entry.fee_structure_id"></option>
                                        </template>
                                    </select>
                                </div>
                                <div class="w-40">
                                    <label class="block text-sm font-medium text-gray-700 dark:text-gray-300">Beigetreten am *</label>
                                    <input type="date" :name="'departments[' + index + '][joined_at]'" x-model="entry.joined_at" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                </div>
                                <div>
                                    <button type="button" x-on:click="removeEntry(index)"
                                        class="inline-flex items-center px-3 py-2 bg-red-100 text-red-700 rounded-md hover:bg-red-200 text-sm">
                                        Entfernen
                                    </button>
                                </div>
                            </div>
                        </template>

                        <button type="button" x-on:click="addEntry()"
                            class="inline-flex items-center px-4 py-2 bg-gray-100 dark:bg-gray-900 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest hover:bg-gray-200 transition ease-in-out duration-150">
                            + Abteilung hinzufuegen
                        </button>

                        @php
                            $deptFeeData = $departments->mapWithKeys(fn($d) => [
                                $d->id => $d->activeFeeStructures->map(fn($fs) => ['id' => $fs->id, 'name' => $fs->name]),
                            ]);
                            $existingDepts = $member->departments->where('pivot.left_at', null)->map(fn($d) => [
                                'department_id' => (string) $d->id,
                                'fee_structure_id' => (string) $d->pivot->fee_structure_id,
                                'joined_at' => $d->pivot->joined_at,
                            ])->values();
                        @endphp
                        <script>
                            function departmentManager() {
                                const deptData = @json($deptFeeData);
                                const existing = @json($existingDepts);
                                return {
                                    entries: existing.length > 0 ? existing : [],
                                    deptFeeStructures: deptData,
                                    addEntry() {
                                        this.entries.push({
                                            department_id: '',
                                            fee_structure_id: '',
                                            joined_at: '{{ date('Y-m-d') }}'
                                        });
                                    },
                                    removeEntry(index) {
                                        this.entries.splice(index, 1);
                                    },
                                    getFeeStructures(deptId) {
                                        return this.deptFeeStructures[deptId] || [];
                                    },
                                    updateFeeStructures(index) {
                                        this.entries[index].fee_structure_id = '';
                                    }
                                };
                            }
                        </script>
                    </div>
                </div>

                <div class="flex justify-end space-x-3">
                    <a href="{{ route('members.show', $member) }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
                        Abbrechen
                    </a>
                    <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition ease-in-out duration-150">
                        Speichern
                    </button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
