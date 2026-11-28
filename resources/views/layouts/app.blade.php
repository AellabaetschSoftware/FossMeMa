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


        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-100 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
        <x-confirm-dialog />

        <div x-data="{ sidebar: false }" class="min-h-screen">
            @include('layouts.navigation')

            <div class="lg:ps-64">
                <!-- Page Heading -->
                @isset($header)
                    <header class="px-4 pb-1 pt-6 sm:px-6 lg:px-8">
                        {{ $header }}
                    </header>
                @endisset

                <!-- Page Content -->
                <main>
                    {{ $slot }}
                </main>
            </div>
        </div>
        @stack('scripts')
    </body>
</html>
