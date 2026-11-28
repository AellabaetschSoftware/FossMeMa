<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Mitglied bearbeiten: {{ $member->full_name }}
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('members._form', ['action' => route('members.update', $member), 'member' => $member, 'departments' => $departments])
        </div>
    </div>
</x-app-layout>
