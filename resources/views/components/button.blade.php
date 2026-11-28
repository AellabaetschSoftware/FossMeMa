@props(['variant' => 'primary', 'size' => 'md'])

{{--
    One button style for the whole app. Renders a link when an href is given, otherwise a button.
    Variants: primary (the main action), secondary, danger, danger-soft, success.
    Sizes: md, sm (toolbars and table rows).
--}}
@php
$base = 'inline-flex items-center justify-center gap-2 rounded-md border font-medium leading-5 transition duration-150 ease-in-out focus:outline-hidden focus-visible:ring-2 focus-visible:ring-indigo-500 focus-visible:ring-offset-2 dark:focus-visible:ring-offset-gray-800 disabled:cursor-not-allowed disabled:opacity-50';

$sizes = [
    'md' => 'px-4 py-2 text-sm',
    'sm' => 'px-2.5 py-1 text-sm',
];

$variants = [
    'primary' => 'border-transparent bg-indigo-600 text-white hover:bg-indigo-500 active:bg-indigo-700',
    'secondary' => 'border-gray-300 bg-white text-gray-700 shadow-xs hover:bg-gray-50 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700',
    'danger' => 'border-transparent bg-red-600 text-white hover:bg-red-500 active:bg-red-700',
    'danger-soft' => 'border-transparent bg-red-100 text-red-700 hover:bg-red-200 dark:bg-red-900/40 dark:text-red-300 dark:hover:bg-red-900/60',
    'success' => 'border-transparent bg-green-700 text-white hover:bg-green-600 active:bg-green-800',
];

$classes = $base.' '.($sizes[$size] ?? $sizes['md']).' '.($variants[$variant] ?? $variants['primary']);
@endphp

@if ($attributes->has('href'))
    <a {{ $attributes->merge(['class' => $classes]) }}>{{ $slot }}</a>
@else
    <button {{ $attributes->merge(['type' => 'button', 'class' => $classes]) }}>{{ $slot }}</button>
@endif
