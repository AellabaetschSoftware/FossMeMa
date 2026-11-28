<x-app-layout>
    <x-slot name="header">
        <h1 class="text-2xl font-semibold tracking-tight text-gray-900 dark:text-gray-100">
            Neues Mitglied
        </h1>
    </x-slot>

    <div class="py-6">
        <div class="max-w-4xl px-4 sm:px-6 lg:px-8">
            @include('members._form', ['action' => route('members.store'), 'member' => null, 'departments' => $departments, 'nextMemberNumber' => $nextMemberNumber])
        </div>
    </div>
</x-app-layout>
