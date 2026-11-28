<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Rolle: {{ $role->display_name ?? ucfirst($role->name) }}
            </h1>
            <div class="flex flex-wrap gap-2">
                <x-button variant="secondary" href="{{ route('roles.index') }}">Zurück</x-button>
                @can('users.edit')
                    @if ($role->name !== 'admin')
                        <x-button variant="primary" href="{{ route('roles.edit', $role) }}">Bearbeiten</x-button>
                    @endif
                @endcan
            </div>
        </div>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl px-4 sm:px-6 lg:px-8">
            @if ($role->name === 'admin')
                <p class="mb-4 text-sm text-gray-600 dark:text-gray-400">Die Administrator-Rolle hat immer alle Rechte und kann nicht geändert werden.</p>
            @endif

            @foreach ($permissions as $groupName => $groupPermissions)
                <div class="mb-4 overflow-hidden rounded-md border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800">
                    <div class="p-6">
                        <h2 class="mb-4 text-lg font-medium text-gray-900 dark:text-gray-100">{{ $groupName ?? 'Sonstige' }}</h2>
                        <ul class="grid grid-cols-1 gap-3 md:grid-cols-2">
                            @foreach ($groupPermissions as $permission)
                                @php $granted = in_array($permission->name, $rolePermissions); @endphp
                                <li class="flex items-center gap-2 text-sm {{ $granted ? 'text-gray-900 dark:text-gray-100' : 'text-gray-400 dark:text-gray-500' }}">
                                    @if ($granted)
                                        <svg class="h-4 w-4 shrink-0 text-green-600 dark:text-green-400" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path fill-rule="evenodd" d="M16.7 5.3a1 1 0 010 1.4l-7.5 7.5a1 1 0 01-1.4 0L3.3 9.7a1 1 0 011.4-1.4l3.8 3.8 6.8-6.8a1 1 0 011.4 0z" clip-rule="evenodd" /></svg>
                                        <span class="sr-only">Erlaubt:</span>
                                    @else
                                        <svg class="h-4 w-4 shrink-0" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true"><path d="M5 9h10a1 1 0 010 2H5a1 1 0 010-2z" /></svg>
                                        <span class="sr-only">Nicht erlaubt:</span>
                                    @endif
                                    {{ $permission->display_name ?? $permission->name }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endforeach
        </div>
    </div>
</x-app-layout>
