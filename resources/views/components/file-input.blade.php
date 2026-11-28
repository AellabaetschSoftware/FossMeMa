@props(['name', 'id' => null])

{{--
    File picker that looks like an input: a bordered field with a visible "Datei auswählen" button.
    Classes are written out in full (Tailwind only generates what it finds literally in the source).
--}}
<input type="file" name="{{ $name }}" id="{{ $id ?? $name }}"
    {{ $attributes->merge(['class' => 'block w-full cursor-pointer rounded-md border border-gray-300 bg-white text-sm text-gray-600 shadow-xs focus:outline-hidden focus-visible:ring-2 focus-visible:ring-brand-500 dark:border-gray-600 dark:bg-gray-700 dark:text-gray-300 file:mr-4 file:cursor-pointer file:border-0 file:border-r file:border-gray-300 file:bg-gray-100 file:px-4 file:py-2 file:text-sm file:font-medium file:text-gray-700 hover:file:bg-gray-200 dark:file:border-gray-500 dark:file:bg-gray-600 dark:file:text-gray-100 dark:hover:file:bg-gray-500']) }}>
