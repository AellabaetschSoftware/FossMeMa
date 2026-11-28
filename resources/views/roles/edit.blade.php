<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Berechtigungen: {{ $role->display_name ?? ucfirst($role->name) }}
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl px-4 sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('roles.update', $role) }}">
                @csrf
                @method('PUT')

                @foreach ($permissions as $groupName => $groupPermissions)
                    <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700 mb-4">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ $groupName ?? 'Sonstige' }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach ($groupPermissions as $permission)
                                    <label class="flex items-center">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                            {{ in_array($permission->name, $rolePermissions) ? 'checked' : '' }}
                                            {{-- Rights you do not hold yourself cannot be handed out --}}
                                            {{ in_array($permission->name, $rolePermissions) || in_array($permission->name, $ownPermissions) ? '' : 'disabled' }}
                                            class="rounded-sm border-gray-300 dark:border-gray-600 text-brand-600 shadow-xs focus:ring-brand-500">
                                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">{{ $permission->display_name ?? $permission->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

                @error('permissions') <p class="mb-4 text-sm text-red-600">{{ $message }}</p> @enderror

                <div class="flex justify-end space-x-3">
                    <x-button variant="secondary" href="{{ route('roles.index') }}">
                        Abbrechen
                    </x-button>
                    <x-button variant="primary" type="submit">
                        Speichern
                    </x-button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
