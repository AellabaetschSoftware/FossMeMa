<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="robots" content="noindex">

        <title>Einrichtung – {{ config('app.name') }}</title>

        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="bg-gray-100 font-sans text-gray-900 antialiased dark:bg-gray-900 dark:text-gray-100">
        <div class="mx-auto flex min-h-screen max-w-2xl flex-col px-4 py-10">
            <div class="flex items-center gap-3 text-gray-900 dark:text-gray-100">
                <x-application-logo class="h-10 w-10" />
                <span class="text-2xl font-semibold tracking-tight">{{ config('app.name') }}</span>
            </div>

            <ol class="mt-8 flex flex-wrap gap-x-6 gap-y-2 text-sm" aria-label="Fortschritt der Einrichtung">
                @php($reached = true)
                @foreach (\App\Installer\Steps::ALL as $key => $label)
                    @if ($key === $current)
                        <li class="font-semibold text-brand-700 dark:text-brand-300" aria-current="step">{{ $loop->iteration }}. {{ $label }}</li>
                        @php($reached = false)
                    @elseif ($reached)
                        <li class="text-gray-500 dark:text-gray-400">{{ $loop->iteration }}. {{ $label }} ✓</li>
                    @else
                        <li class="text-gray-400 dark:text-gray-500">{{ $loop->iteration }}. {{ $label }}</li>
                    @endif
                @endforeach
            </ol>

            <main class="mt-6 w-full border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-800">
                {{ $slot }}
            </main>
        </div>
    </body>
</html>
