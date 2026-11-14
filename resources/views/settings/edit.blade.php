<x-app-layout>
    <x-slot name="header">
        <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Einstellungen
        </h2>
    </x-slot>

    @php
        $inputClass = 'mt-1 block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 shadow-sm focus:border-indigo-500 dark:focus:border-indigo-400 focus:ring-indigo-500 dark:focus:ring-indigo-400 sm:text-sm';
    @endphp

    <div class="py-12">
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded">
                    {{ session('success') }}
                </div>
            @endif

            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                @method('PUT')

                @foreach ($groups as $group => $title)
                    @continue(! isset($settings[$group]))
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-sm sm:rounded-lg mb-6">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ $title }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                                @foreach ($settings[$group] as $setting)
                                    @php
                                        $field = "settings[{$group}][{$setting->key}]";
                                        $errorKey = "settings.{$group}.{$setting->key}";
                                        $id = "setting-{$group}-{$setting->key}";
                                        $value = old($errorKey, $setting->type === 'encrypted' ? '' : $setting->value);
                                    @endphp
                                    <div>
                                        <label for="{{ $id }}" class="block text-sm font-medium text-gray-700 dark:text-gray-300">{{ $setting->description ?? $setting->key }}</label>

                                        @if (isset($options[$setting->key]))
                                            <select name="{{ $field }}" id="{{ $id }}" class="{{ $inputClass }}">
                                                @foreach ($options[$setting->key] as $optionValue => $optionLabel)
                                                    <option value="{{ $optionValue }}" @selected($value === (string) $optionValue)>{{ $optionLabel }}</option>
                                                @endforeach
                                            </select>
                                        @elseif ($setting->type === 'boolean')
                                            <input type="hidden" name="{{ $field }}" value="0">
                                            <label class="mt-2 inline-flex items-center">
                                                <input type="checkbox" name="{{ $field }}" id="{{ $id }}" value="1" @checked(filter_var($value, FILTER_VALIDATE_BOOLEAN))
                                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 shadow-sm focus:ring-indigo-500">
                                                <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">Aktiviert</span>
                                            </label>
                                        @elseif ($setting->type === 'encrypted')
                                            <input type="password" name="{{ $field }}" id="{{ $id }}" value="" autocomplete="new-password"
                                                placeholder="{{ filled($setting->value) ? 'Gespeichert - leer lassen zum Beibehalten' : '' }}"
                                                class="{{ $inputClass }}">
                                        @elseif ($setting->type === 'integer')
                                            <input type="number" name="{{ $field }}" id="{{ $id }}" value="{{ $value }}" class="{{ $inputClass }}">
                                        @else
                                            <input type="text" name="{{ $field }}" id="{{ $id }}" value="{{ $value }}" class="{{ $inputClass }}">
                                        @endif

                                        @error($errorKey) <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                @can('settings.edit')
                    <div class="flex justify-end">
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-indigo-600 border border-transparent rounded-md font-semibold text-xs text-white uppercase tracking-widest hover:bg-indigo-700 transition ease-in-out duration-150">
                            Speichern
                        </button>
                    </div>
                @endcan
            </form>
        </div>
    </div>
</x-app-layout>
