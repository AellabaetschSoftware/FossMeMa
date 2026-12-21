<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="{{ auth()->check() && auth()->user()->dark_mode ? 'dark' : '' }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        @php
            // Tab title = page heading (the h1 of the header slot) plus the app name
            $pageTitle = isset($header) && preg_match('/<h1[^>]*>(.*?)<\/h1>/s', (string) $header, $heading)
                ? trim(preg_replace('/\s+/', ' ', strip_tags($heading[1])))
                : null;
        @endphp
        <title>{{ $pageTitle ? $pageTitle.' – ' : '' }}{{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-100 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
        <div class="mx-auto min-h-screen max-w-6xl px-4 py-8 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between gap-4">
                <a href="/" class="flex items-center gap-3 rounded-md text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-100">
                    <x-application-logo class="h-8 w-8" />
                    <span class="text-xl font-semibold tracking-tight">{{ config('app.name') }}</span>
                </a>
                <a href="{{ auth()->check() ? route('dashboard') : route('login') }}" class="text-sm text-brand-700 underline hover:text-brand-900 dark:text-brand-300 dark:hover:text-brand-100">
                    {{ auth()->check() ? 'Zur Übersicht' : 'Zur Anmeldung' }}
                </a>
            </div>

            @isset($header)
                <header class="pb-1 pt-8">
                    {{ $header }}
                </header>
            @endisset

            <main class="py-4">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
