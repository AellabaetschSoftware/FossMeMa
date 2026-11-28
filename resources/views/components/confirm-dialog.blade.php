{{--
    The one confirmation dialog of the app, shared by everything that carries `data-confirm`
    (see resources/js/ui-actions.js). The script fills in the texts and shows the matching accept button.
--}}
<dialog id="confirm-dialog" aria-labelledby="confirm-dialog-title" aria-describedby="confirm-dialog-message"
    class="m-auto w-full max-w-md border border-gray-200 bg-white p-0 text-gray-900 shadow-lg backdrop:bg-gray-900/60 dark:border-gray-700 dark:bg-gray-800 dark:text-gray-100">
    <div class="p-6">
        <h2 id="confirm-dialog-title" class="text-lg font-semibold text-gray-900 dark:text-gray-100">Bitte bestätigen</h2>
        <p id="confirm-dialog-message" class="mt-2 text-sm text-gray-600 dark:text-gray-300"></p>
    </div>
    <div class="flex justify-end gap-3 border-t border-gray-200 bg-gray-50 px-6 py-4 dark:border-gray-700 dark:bg-gray-900/40">
        <x-button variant="secondary" data-confirm-cancel autofocus>Abbrechen</x-button>
        <x-button variant="primary" data-confirm-accept="primary">Bestätigen</x-button>
        <x-button variant="danger" data-confirm-accept="danger" hidden>Bestätigen</x-button>
        <x-button variant="success" data-confirm-accept="success" hidden>Bestätigen</x-button>
    </div>
</dialog>
