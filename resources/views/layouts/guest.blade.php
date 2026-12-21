<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ config('app.name', 'Laravel') }}</title>


        <!-- Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-100 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
        <div class="flex min-h-screen flex-col items-center justify-center px-4 py-10">
            <a href="/" class="flex items-center gap-3 rounded-md text-gray-900 focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 dark:text-gray-100">
                <x-application-logo class="h-10 w-10" />
                <span class="text-2xl font-semibold tracking-tight">{{ config('app.name') }}</span>
            </a>

            <div class="mt-8 w-full overflow-hidden rounded-md border border-gray-200 bg-white px-6 py-6 dark:border-gray-700 dark:bg-gray-800 sm:max-w-md">
                {{ $slot }}
            </div>

            <a href="{{ route('licenses') }}" class="mt-6 text-sm text-gray-600 underline hover:text-gray-900 dark:text-gray-400 dark:hover:text-gray-100">Lizenzen</a>
        </div>
    </body>
</html>
