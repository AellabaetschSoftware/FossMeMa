@php
    $user = Auth::user();
    $groups = \App\Support\Navigation::for($user);
    $roleName = $user->roles->first()?->display_name;
    $darkModeLabel = $user->dark_mode ? 'Heller Modus' : 'Dunkler Modus';
@endphp

<nav x-data="{ open: false }" class="border-b border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-800" aria-label="Hauptnavigation">
    <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
        <div class="flex h-16 justify-between">
            <div class="flex">
                <div class="flex shrink-0 items-center">
                    <a href="{{ route('dashboard') }}" class="rounded-xs text-lg font-bold text-indigo-600 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-indigo-400">
                        FossMeMa
                    </a>
                </div>

                <!-- Desktop navigation -->
                <div class="hidden gap-x-6 lg:-my-px lg:ms-10 lg:flex">
                    @foreach ($groups as $group)
                        @if ($group['href'])
                            <x-nav-link :href="$group['href']" :active="$group['active']">{{ $group['label'] }}</x-nav-link>
                        @else
                            <x-nav-group :label="$group['label']" :active="$group['active']">
                                @foreach ($group['items'] as $item)
                                    <x-dropdown-link :href="$item['href']" :active="$item['active']" role="menuitem">{{ $item['label'] }}</x-dropdown-link>
                                @endforeach
                            </x-nav-group>
                        @endif
                    @endforeach
                </div>
            </div>

            <!-- User menu -->
            <div class="hidden lg:ms-6 lg:flex lg:items-center">
                <x-dropdown align="right" width="56">
                    <x-slot name="trigger">
                        <button type="button" class="inline-flex max-w-56 items-center gap-2 rounded-md px-2 py-1.5 text-sm font-medium text-gray-600 transition hover:bg-gray-100 hover:text-gray-800 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-gray-300 dark:hover:bg-gray-700 dark:hover:text-gray-100" aria-haspopup="menu">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-indigo-100 text-xs font-semibold text-indigo-700 dark:bg-indigo-900/60 dark:text-indigo-200" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
                            <span class="truncate">{{ $user->name }}</span>
                            <svg class="h-4 w-4 shrink-0" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                            </svg>
                        </button>
                    </x-slot>

                    <x-slot name="content">
                        <div class="border-b border-gray-100 px-4 py-3 dark:border-gray-600">
                            <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">{{ $user->name }}</p>
                            <p class="truncate text-xs text-gray-500 dark:text-gray-400">{{ $user->email }}</p>
                            @if ($roleName)
                                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">{{ $roleName }}</p>
                            @endif
                        </div>

                        <x-dropdown-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">Profil</x-dropdown-link>

                        <form method="POST" action="{{ route('dark-mode.toggle') }}">
                            @csrf
                            <x-dropdown-link :href="route('dark-mode.toggle')" onclick="event.preventDefault(); this.closest('form').submit();">{{ $darkModeLabel }}</x-dropdown-link>
                        </form>

                        <form method="POST" action="{{ route('logout') }}">
                            @csrf
                            <x-dropdown-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Abmelden</x-dropdown-link>
                        </form>
                    </x-slot>
                </x-dropdown>
            </div>

            <!-- Hamburger -->
            <div class="-me-2 flex items-center lg:hidden">
                <button type="button" @click="open = ! open" :aria-expanded="open" aria-controls="mobile-menu" aria-label="Menü" class="inline-flex items-center justify-center rounded-md p-2 text-gray-500 transition hover:bg-gray-100 hover:text-gray-700 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200">
                    <svg class="h-6 w-6" stroke="currentColor" fill="none" viewBox="0 0 24 24" aria-hidden="true">
                        <path :class="{'hidden': open, 'inline-flex': ! open }" class="inline-flex" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        <path :class="{'hidden': ! open, 'inline-flex': open }" class="hidden" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>
        </div>
    </div>

    <!-- Mobile navigation -->
    <div id="mobile-menu" :class="{'block': open, 'hidden': ! open}" class="hidden lg:hidden">
        <div class="space-y-1 pb-3 pt-2">
            @foreach ($groups as $group)
                @if ($group['href'])
                    <x-responsive-nav-link :href="$group['href']" :active="$group['active']">{{ $group['label'] }}</x-responsive-nav-link>
                @else
                    <p class="px-4 pb-1 pt-3 text-xs font-semibold text-gray-500 dark:text-gray-400">{{ $group['label'] }}</p>
                    @foreach ($group['items'] as $item)
                        <x-responsive-nav-link :href="$item['href']" :active="$item['active']" :nested="true">{{ $item['label'] }}</x-responsive-nav-link>
                    @endforeach
                @endif
            @endforeach
        </div>

        <div class="border-t border-gray-200 pb-2 pt-4 dark:border-gray-600">
            <div class="px-4">
                <div class="text-base font-medium text-gray-800 dark:text-gray-200">{{ $user->name }}</div>
                <div class="text-sm text-gray-500 dark:text-gray-400">{{ $user->email }}</div>
                @if ($roleName)
                    <div class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">{{ $roleName }}</div>
                @endif
            </div>

            <div class="mt-3 space-y-1">
                <x-responsive-nav-link :href="route('profile.edit')" :active="request()->routeIs('profile.*')">Profil</x-responsive-nav-link>

                <form method="POST" action="{{ route('dark-mode.toggle') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('dark-mode.toggle')" onclick="event.preventDefault(); this.closest('form').submit();">{{ $darkModeLabel }}</x-responsive-nav-link>
                </form>

                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <x-responsive-nav-link :href="route('logout')" onclick="event.preventDefault(); this.closest('form').submit();">Abmelden</x-responsive-nav-link>
                </form>
            </div>
        </div>
    </div>
</nav>
