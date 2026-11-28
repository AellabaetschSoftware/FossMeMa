<x-app-layout>
    <x-slot name="header">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
                Benutzerverwaltung
            </h1>
            @can('users.create')
            <x-button variant="primary" href="{{ route('users.create') }}">
                Neuer Benutzer
            </x-button>
            @endcan
        </div>
    </x-slot>

    <div class="py-6">
        <div class="px-4 sm:px-6 lg:px-8">
            @if (session('success'))
                <div class="mb-4 bg-green-100 dark:bg-green-900/50 border border-green-400 dark:border-green-600 text-green-700 dark:text-green-300 px-4 py-3 rounded-sm">
                    {{ session('success') }}
                </div>
            @endif

            @if (session('error'))
                <div class="mb-4 bg-red-100 dark:bg-red-900/50 border border-red-400 dark:border-red-600 text-red-700 dark:text-red-300 px-4 py-3 rounded-sm">
                    {{ session('error') }}
                </div>
            @endif

            <div class="bg-white dark:bg-gray-800 overflow-hidden rounded-md border border-gray-200 dark:border-gray-700">
                <div class="p-6">
                    <div class="overflow-x-auto">
                    <table class="table-stack min-w-full divide-y divide-gray-200 dark:divide-gray-700">
                        <thead class="bg-gray-50 dark:bg-gray-700">
                            <tr>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Name</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">E-Mail</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Rolle</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Status</th>
                                <th scope="col" class="px-6 py-3 text-left text-sm font-medium text-gray-600 dark:text-gray-300">Letzter Login</th>
                                <th scope="col" class="px-6 py-3 text-right text-sm font-medium text-gray-600 dark:text-gray-300">Aktionen</th>
                            </tr>
                        </thead>
                        <tbody class="bg-white dark:bg-gray-800 divide-y divide-gray-200 dark:divide-gray-700">
                            @forelse ($users as $user)
                                <tr>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm font-medium text-gray-900 dark:text-gray-100">
                                        {{ $user->name }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $user->email }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        @foreach ($user->roles as $role)
                                            <x-badge color="brand">
                                                {{ $role->display_name ?? ucfirst($role->name) }}
                                            </x-badge>
                                        @endforeach
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm">
                                        @if ($user->is_active)
                                            <x-badge color="green">Aktiv</x-badge>
                                        @else
                                            <x-badge color="red">Inaktiv</x-badge>
                                        @endif
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
                                        {{ $user->last_login_at ? $user->last_login_at->format('d.m.Y H:i') : 'Nie' }}
                                    </td>
                                    <td class="px-6 py-4 whitespace-nowrap text-right text-sm font-medium">
                                        @if (\App\Support\RoleHierarchy::mayManage(auth()->user(), $user))
                                        @can('users.edit')
                                        <a href="{{ route('users.edit', $user) }}" class="text-brand-600 dark:text-brand-400 hover:text-brand-900 dark:hover:text-brand-300 mr-3">Bearbeiten</a>
                                        @endcan

                                        @can('users.delete')
                                        @if ($user->id !== auth()->id())
                                        <form method="POST" action="{{ route('users.destroy', $user) }}" class="inline" data-confirm="Benutzer wirklich löschen?" data-confirm-title="Benutzer löschen" data-confirm-button="Löschen" data-confirm-variant="danger">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-red-600 dark:text-red-400 hover:text-red-900 dark:hover:text-red-300">Löschen</button>
                                        </form>
                                        @endif
                                        @endcan
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-6 py-4 text-center text-sm text-gray-500 dark:text-gray-400">
                                        Keine Benutzer vorhanden.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                    </div>

                    <div class="mt-4">
                        {{ $users->links() }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</x-app-layout>
