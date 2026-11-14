<nav x-data="{ open: false }" class="bg-white dark:bg-gray-800 border-b border-gray-100 dark:border-gray-700">
    <!-- Primary Navigation Menu -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="flex justify-between h-16">
            <div class="flex">
                <!-- Logo -->
                <div class="shrink-0 flex items-center">
                    <a href="{{ route('dashboard') }}" class="text-lg font-bold text-indigo-600 dark:text-indigo-400">
                        FossMeMa
                    </a>
                </div>

                <!-- Navigation Links -->
                <div class="hidden space-x-8 sm:-my-px sm:ms-10 sm:flex">
                    <x-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                        Dashboard
                    </x-nav-link>

                    @can('club.edit')
                    <x-nav-link :href="route('club.edit')" :active="request()->routeIs('club.*')">
                        Vereinsdaten
                    </x-nav-link>
                    @endcan

                    @can('settings.view')
                    <x-nav-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')">
                        Einstellungen
                    </x-nav-link>
                    @endcan

                    @can('users.view')
                    <x-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                        Benutzer
                    </x-nav-link>
                    @endcan

                    @can('users.view')
                    <x-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                        Rollen
                    </x-nav-link>
                    @endcan

                    @can('members.view')
                    <x-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')">
                        Mitglieder
                    </x-nav-link>
                    @endcan

                    @can('departments.view')
                    <x-nav-link :href="route('departments.index')" :active="request()->routeIs('departments.*')">
                        Abteilungen
                    </x-nav-link>
                    @endcan

                    @can('billing.view')
                    <x-nav-link :href="route('billing-runs.index')" :active="request()->routeIs('billing-runs.*') || request()->routeIs('sepa-exports.*')">
                        Abrechnung
                    </x-nav-link>
                    @endcan

                    @can('one_time_fees.view')
                    <x-nav-link :href="route('one-time-fees.index')" :active="request()->routeIs('one-time-fees.*')">
                        Einmalgebuehren
                    </x-nav-link>
                    @endcan

                    @can('templates.view')
                    <x-nav-link :href="route('templates.index')" :active="request()->routeIs('templates.*')">
                        Vorlagen
                    </x-nav-link>
                    @endcan

                    @can('correspondence.view')
                    <x-nav-link :href="route('correspondence.index')" :active="request()->routeIs('correspondence.*')">
                        Korrespondenz
                    </x-nav-link>
                    @endcan

                    @can('audit.view')
                    <x-nav-link :href="route('audit-logs.index')" :active="request()->routeIs('audit-logs.*')">
                        Protokoll
                    </x-nav-link>
                    @endcan
                </div>
            </div>

            <!-- Settings Dropdown -->
            <div class="hidden sm:flex sm:items-center sm:ms-6">
                <x-dropdown align="right" width="48">
                    <x-slot name="trigger">
                        <button class="inline-flex items-center px-3 py-2 border border-transparent text-sm leading-4 font-medium rounded-md text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-800 hover:text-gray-700 dark:text-gray-300 dark:hover:text-gray-300 focus:outline-none transition ease-in-out duration-150">
                            <div>{{ Auth::user()->name }}</div>

                            <div class="ms-1">
                                <svg class="fill-current h-4 w-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20">
                                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                                </svg>
                            </div>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <x-dropdown-link :href="route('profile.edit')">
                            Profil
                        </x-dropdown-link>

                        <!-- Dark Mode Toggle -->
                        <form method="POST" action="{{ route('dark-mode.toggle') }}">
                            @csrf
                            <x-dropdown-link :href="route('dark-mode.toggle')"
                                    onclick="event.preventDefault(); this.closest('form').submit();">
                                {{ auth()->user()->dark_mode ? 'Light Mode' : 'Dark Mode' }}
                            </x-dropdown-link>
                        </form>

                        <!-- Authentication -->
                        <form method="POST" action="{{ route('logout') }}">
                            @csrf

                            <x-dropdown-link :href="route('logout')"
                                    onclick="event.preventDefault();
                                                this.closest('form').submit();">
                                Abmelden
                            </x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center sm:hidden">
                <button @click="open = ! open" class="inline-flex items-center justify-center p-2 rounded-md text-gray-400 dark:text-gray-500 dark:text-gray-400 hover:text-gray-500 dark:text-gray-400 dark:hover:text-gray-400 hover:bg-gray-100 dark:bg-gray-900 dark:hover:bg-gray-700 focus:outline-none focus:bg-gray-100 dark:bg-gray-900 dark:focus:bg-gray-700 focus:text-gray-500 dark:text-gray-400 dark:focus:text-gray-400 transition duration-150 ease-in-out">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Responsive Navigation Menu -->
    <div :class="{'block': open, 'hidden': ! open}" class="hidden sm:hidden">
        <div class="pt-2 pb-3 space-y-1">
            <x-responsive-nav-link :href="route('dashboard')" :active="request()->routeIs('dashboard')">
                Dashboard
            </x-responsive-nav-link>

            @can('club.edit')
            <x-responsive-nav-link :href="route('club.edit')" :active="request()->routeIs('club.*')">
                Vereinsdaten
            </x-responsive-nav-link>
            @endcan

            @can('settings.view')
            <x-responsive-nav-link :href="route('settings.edit')" :active="request()->routeIs('settings.*')">
                Einstellungen
            </x-responsive-nav-link>
            @endcan

            @can('users.view')
            <x-responsive-nav-link :href="route('users.index')" :active="request()->routeIs('users.*')">
                Benutzer
            </x-responsive-nav-link>
            @endcan

            @can('users.view')
            <x-responsive-nav-link :href="route('roles.index')" :active="request()->routeIs('roles.*')">
                Rollen
            </x-responsive-nav-link>
            @endcan

            @can('members.view')
            <x-responsive-nav-link :href="route('members.index')" :active="request()->routeIs('members.*')">
                Mitglieder
            </x-responsive-nav-link>
            @endcan

            @can('departments.view')
            <x-responsive-nav-link :href="route('departments.index')" :active="request()->routeIs('departments.*')">
                Abteilungen
            </x-responsive-nav-link>
            @endcan

            @can('billing.view')
            <x-responsive-nav-link :href="route('billing-runs.index')" :active="request()->routeIs('billing-runs.*') || request()->routeIs('sepa-exports.*')">
                Abrechnung
            </x-responsive-nav-link>
            @endcan

            @can('one_time_fees.view')
            <x-responsive-nav-link :href="route('one-time-fees.index')" :active="request()->routeIs('one-time-fees.*')">
                Einmalgebuehren
            </x-responsive-nav-link>
            @endcan

            @can('templates.view')
            <x-responsive-nav-link :href="route('templates.index')" :active="request()->routeIs('templates.*')">
                Vorlagen
            </x-responsive-nav-link>
            @endcan

            @can('correspondence.view')
            <x-responsive-nav-link :href="route('correspondence.index')" :active="request()->routeIs('correspondence.*')">
                Korrespondenz
            </x-responsive-nav-link>
            @endcan

            @can('audit.view')
            <x-responsive-nav-link :href="route('audit-logs.index')" :active="request()->routeIs('audit-logs.*')">
                Protokoll
            </x-responsive-nav-link>
            @endcan
        </div>

        <!-- Responsive Settings Options -->
        <div class="pt-4 pb-1 border-t border-gray-200 dark:border-gray-600">
            <div class="px-4">
                <div class="font-medium text-base text-gray-800 dark:text-gray-200">{{ Auth::user()->name }}</div>
                <div class="font-medium text-sm text-gray-500 dark:text-gray-400">{{ Auth::user()->email }}</div>
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')">
                    Profil
                </x-responsive-nav-link>

                <!-- Dark Mode Toggle -->
                <form method="POST" action="{{ route('dark-mode.toggle') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('dark-mode.toggle')"
                            onclick="event.preventDefault(); this.closest('form').submit();">
                        {{ auth()->user()->dark_mode ? 'Light Mode' : 'Dark Mode' }}
                    </x-responsive-nav-link>
                </form>

                <!-- Authentication -->
                <form method="POST" action="{{ route('logout') }}">
                    @csrf

                    <x-responsive-nav-link :href="route('logout')"
                            onclick="event.preventDefault();
                                        this.closest('form').submit();">
                        Abmelden
                    </x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
