<x-app-layout>
    <x-slot name="header">
        <h1 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
            Berechtigungen: {{ $role->display_name ?? ucfirst($role->name) }}
        </h1>
    </x-slot>

    <div class="py-12">
        <div class="max-w-4xl mx-auto sm:px-6 lg:px-8">
            <form method="POST" action="{{ route('roles.update', $role) }}">
                @csrf
                @method('PUT')

                @foreach ($permissions as $groupName => $groupPermissions)
                    <div class="bg-white dark:bg-gray-800 overflow-hidden shadow-xs sm:rounded-lg mb-4">
                        <div class="p-6">
                            <h3 class="text-lg font-medium text-gray-900 dark:text-gray-100 mb-4">{{ $groupName ?? 'Sonstige' }}</h3>
                            <div class="grid grid-cols-1 md:grid-cols-2 gap-3">
                                @foreach ($groupPermissions as $permission)
                                    <label class="flex items-center">
                                        <input type="checkbox" name="permissions[]" value="{{ $permission->name }}"
                                            {{ in_array($permission->name, $rolePermissions) ? 'checked' : '' }}
                                            class="rounded-sm border-gray-300 dark:border-gray-600 text-indigo-600 shadow-xs focus:ring-indigo-500">
                                        <span class="ml-2 text-sm text-gray-700 dark:text-gray-300">{{ $permission->display_name ?? $permission->name }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                @endforeach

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
