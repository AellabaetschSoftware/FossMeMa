@props(['active' => false])

@php
$classes = 'block w-full px-4 py-2 text-start text-sm leading-5 transition duration-150 ease-in-out focus:outline-hidden focus-visible:bg-gray-100 dark:focus-visible:bg-gray-600 ';
$classes .= $active
    ? 'bg-indigo-50 font-medium text-indigo-700 dark:bg-indigo-900/40 dark:text-indigo-300'
    : 'text-gray-700 hover:bg-gray-100 dark:text-gray-300 dark:hover:bg-gray-600';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }} @if ($active) aria-current="page" @endif>{{ $slot }}</a>
