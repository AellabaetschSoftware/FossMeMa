@props(['active' => false, 'nested' => false])

@php
$classes = 'block w-full border-l-4 py-2 pe-4 text-start text-base font-medium transition duration-150 ease-in-out focus:outline-hidden focus-visible:bg-gray-50 dark:focus-visible:bg-gray-700 ';
$classes .= $nested ? 'ps-6 ' : 'ps-3 ';
$classes .= $active
    ? 'border-indigo-400 bg-indigo-50 text-indigo-700 dark:border-indigo-500 dark:bg-indigo-900/40 dark:text-indigo-300'
    : 'border-transparent text-gray-600 hover:border-gray-300 hover:bg-gray-50 hover:text-gray-800 dark:text-gray-400 dark:hover:border-gray-600 dark:hover:bg-gray-700 dark:hover:text-gray-200';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>
    {{ $slot }}
</a>
