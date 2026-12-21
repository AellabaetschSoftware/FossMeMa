@php
    $user = Auth::user();
    $groups = \App\Support\Navigation::for($user);
    $roleName = $user->roles->first()?->display_name;
    $darkMode = (bool) $user->dark_mode;

    $linkBase = 'block rounded-md px-3 py-1.5 text-sm transition focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-300 ';
    $linkIdle = 'text-brand-100/80 hover:bg-white/10 hover:text-white';
    $linkActive = 'bg-white/15 font-medium text-white';
@endphp

{{-- Mobile top bar --}}
<div class="sticky top-0 z-30 flex h-14 items-center justify-between bg-brand-950 px-4 lg:hidden">
    <a href="{{ route('dashboard') }}" class="flex items-center gap-2 text-white focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-300">
        <x-application-logo class="h-7 w-7" />
        <span class="font-semibold">{{ config('app.name') }}</span>
    </a>
    <button type="button" @click="sidebar = true" :aria-expanded="sidebar" aria-controls="sidebar" aria-label="Menü öffnen" class="rounded-md p-2 text-brand-100 hover:bg-white/10 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-300">
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16" /></svg>
    </button>
</div>

<div x-show="sidebar" x-transition.opacity @click="sidebar = false" class="fixed inset-0 z-40 bg-black/50 lg:hidden" style="display: none;" aria-hidden="true"></div>

<aside id="sidebar"
    :class="sidebar ? 'translate-x-0' : '-translate-x-full'"
    @keydown.escape.window="sidebar = false"
    class="fixed inset-y-0 start-0 z-50 flex w-64 -translate-x-full flex-col bg-brand-950 transition-transform duration-200 lg:translate-x-0">
    <div class="flex h-16 shrink-0 items-center justify-between px-5">
        <a href="{{ route('dashboard') }}" class="flex items-center gap-2.5 rounded-md text-white focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-300">
            <x-application-logo class="h-8 w-8" />
            <span class="text-lg font-semibold tracking-tight">{{ config('app.name') }}</span>
        </a>
        <button type="button" @click="sidebar = false" aria-label="Menü schließen" class="rounded-md p-1.5 text-brand-100 hover:bg-white/10 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-300 lg:hidden">
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" /></svg>
        </button>
    </div>

    <nav class="flex-1 space-y-5 overflow-y-auto px-3 py-3" aria-label="Hauptnavigation">
        @foreach ($groups as $group)
            @if ($group['href'])
                <a href="{{ $group['href'] }}" class="{{ $linkBase }}{{ $group['active'] ? $linkActive : $linkIdle }}" @if ($group['active']) aria-current="page" @endif>{{ $group['label'] }}</a>
            @else
                <div>
                    <p class="px-3 pb-1.5 text-xs font-medium text-brand-300/70">{{ $group['label'] }}</p>
                    <div class="space-y-0.5">
                        @foreach ($group['items'] as $item)
                            <a href="{{ $item['href'] }}" class="{{ $linkBase }}{{ $item['active'] ? $linkActive : $linkIdle }}" @if ($item['active']) aria-current="page" @endif>{{ $item['label'] }}</a>
                        @endforeach
                    </div>
                </div>
            @endif
        @endforeach
    </nav>

    <div class="shrink-0 border-t border-white/10 p-3">
        <div class="flex items-center gap-3 px-3 py-2">
            <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-brand-600 text-sm font-semibold text-white" aria-hidden="true">{{ mb_strtoupper(mb_substr($user->name, 0, 1)) }}</span>
            <div class="min-w-0">
                <p class="truncate text-sm font-medium text-white">{{ $user->name }}</p>
                @if ($roleName)
                    <p class="truncate text-xs text-brand-200/70">{{ $roleName }}</p>
                @endif
            </div>
        </div>
        <div class="mt-1 space-y-0.5">
            <a href="{{ route('profile.edit') }}" class="{{ $linkBase }}{{ request()->routeIs('profile.*') ? $linkActive : $linkIdle }}">Profil</a>
            <a href="{{ route('licenses') }}" class="{{ $linkBase }}{{ request()->routeIs('licenses') ? $linkActive : $linkIdle }}">Lizenzen</a>
            <form method="POST" action="{{ route('dark-mode.toggle') }}">
                @csrf
                {{-- A switch: the label stays the same, the position shows the state --}}
                <button type="submit" role="switch" aria-checked="{{ $darkMode ? 'true' : 'false' }}" class="{{ $linkBase }}{{ $linkIdle }} flex w-full items-center justify-between gap-3 text-start">
                    <span>Dunkler Modus</span>
                    <span class="relative inline-flex h-5 w-9 shrink-0 items-center rounded-full border {{ $darkMode ? 'border-brand-300 bg-brand-500' : 'border-white/30 bg-white/10' }}" aria-hidden="true">
                        <span class="inline-block h-3.5 w-3.5 rounded-full bg-white transition {{ $darkMode ? 'translate-x-[1.1rem]' : 'translate-x-0.5' }}"></span>
                    </span>
                </button>
            </form>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" class="{{ $linkBase }}{{ $linkIdle }} w-full text-start">Abmelden</button>
            </form>
        </div>
    </div>
</aside>
