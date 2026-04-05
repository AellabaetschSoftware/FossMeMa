<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Beitragsstruktur bearbeiten: {{ $feeStructure->name }}
        </h2>
    </x-slot>

    <div class="py-12">
        <div class="max-w-2xl mx-auto sm:px-6 lg:px-8">
            <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg">
                <div class="p-6">
                    <form method="POST" action="{{ route('departments.fee-structures.update', [$department, $feeStructure]) }}">
                        @csrf
                        @method('PUT')

                        <div class="mb-4">
                            <label for="name" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Name *</label>
                            <input type="text" name="name" id="name" value="{{ old('name', $feeStructure->name) }}" required
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            @error('name') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4">
                            <label for="description" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Beschreibung</label>
                            <input type="text" name="description" id="description" value="{{ old('description', $feeStructure->description) }}" maxlength="500"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                            @error('description') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        </div>

                        <div class="mb-4 border-t pt-4">
                            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Beitraege (in EUR)</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="amount_monthly" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Monatlich *</label>
                                    <input type="number" name="amount_monthly" id="amount_monthly" value="{{ old('amount_monthly', $feeStructure->amount_monthly) }}" step="0.01" min="0" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    @error('amount_monthly') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="amount_quarterly" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Quartalsweise *</label>
                                    <input type="number" name="amount_quarterly" id="amount_quarterly" value="{{ old('amount_quarterly', $feeStructure->amount_quarterly) }}" step="0.01" min="0" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    @error('amount_quarterly') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="amount_halfyearly" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Halbjaehrlich *</label>
                                    <input type="number" name="amount_halfyearly" id="amount_halfyearly" value="{{ old('amount_halfyearly', $feeStructure->amount_halfyearly) }}" step="0.01" min="0" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    @error('amount_halfyearly') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="amount_yearly" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Jaehrlich *</label>
                                    <input type="number" name="amount_yearly" id="amount_yearly" value="{{ old('amount_yearly', $feeStructure->amount_yearly) }}" step="0.01" min="0" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    @error('amount_yearly') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-4 border-t pt-4">
                            <h3 class="text-sm font-semibold text-gray-700 dark:text-gray-300 mb-3">Gueltigkeit</h3>
                            <div class="grid grid-cols-2 gap-4">
                                <div>
                                    <label for="valid_from" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gueltig ab *</label>
                                    <input type="date" name="valid_from" id="valid_from" value="{{ old('valid_from', $feeStructure->valid_from->format('Y-m-d')) }}" required
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    @error('valid_from') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                                <div>
                                    <label for="valid_to" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Gueltig bis (leer = unbefristet)</label>
                                    <input type="date" name="valid_to" id="valid_to" value="{{ old('valid_to', $feeStructure->valid_to?->format('Y-m-d')) }}"
                                        class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                                    @error('valid_to') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                </div>
                            </div>
                        </div>

                        <div class="mb-4">
                            <label for="sort_order" class="block text-sm font-medium text-gray-700 dark:text-gray-300">Sortierung</label>
                            <input type="number" name="sort_order" id="sort_order" value="{{ old('sort_order', $feeStructure->sort_order) }}" min="0"
                                class="mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm">
                        </div>

                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $feeStructure->is_active) ? 'checked' : '' }}
                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Aktiv</span>
                            </label>
                        </div>

                        <div class="flex justify-end space-x-3">
                            <a href="{{ route('departments.fee-structures.index', $department) }}" class="inline-flex items-center px-4 py-2 bg-white dark:bg-gray-800 border border-gray-300 dark:border-gray-600 rounded-md font-semibold text-xs text-gray-700 dark:text-gray-300 uppercase tracking-widest shadow-sm hover:bg-gray-50 dark:hover:bg-gray-700 transition ease-in-out duration-150">
                                Abbrechen
                            </a>
                            <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition ease-in-out duration-150">
                                Speichern
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
