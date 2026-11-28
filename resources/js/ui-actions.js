/**
 * Small page actions without inline JavaScript (Content-Security-Policy):
 * - `data-confirm="Question?"` on a form, button or link asks in the shared dialog before the action runs.
 *   Optional: `data-confirm-title`, `data-confirm-button` (label of the accept button) and
 *   `data-confirm-variant` (primary, danger or success: the look of the accept button).
 * - `data-history-back` on a button goes back one page
 */
const dialog = document.getElementById('confirm-dialog');

// Elements the user has confirmed: their next click/submit goes through without asking again
const approved = new WeakSet();

function ask(element) {
    const data = element.dataset;
    const variant = ['danger', 'success'].includes(data.confirmVariant) ? data.confirmVariant : 'primary';

    dialog.querySelector('#confirm-dialog-title').textContent = data.confirmTitle || 'Bitte bestätigen';
    dialog.querySelector('#confirm-dialog-message').textContent = data.confirm;

    dialog.querySelectorAll('[data-confirm-accept]').forEach((button) => {
        const active = button.dataset.confirmAccept === variant;

        button.hidden = !active;
        button.textContent = data.confirmButton || 'Bestätigen';
    });

    dialog.returnValue = '';
    dialog.showModal();

    // The cancel button has focus first, so Enter never confirms a destructive action by accident
    dialog.querySelector('[data-confirm-cancel]').focus();

    dialog.addEventListener('close', () => {
        if (dialog.returnValue !== 'accepted') {
            return;
        }

        approved.add(element);

        if (element instanceof HTMLFormElement) {
            element.requestSubmit();
        } else {
            element.click();
        }
    }, { once: true });
}

if (dialog) {
    dialog.addEventListener('click', (event) => {
        if (event.target.closest('[data-confirm-accept]')) {
            dialog.returnValue = 'accepted';
            dialog.close('accepted');
        } else if (event.target.closest('[data-confirm-cancel]') || event.target === dialog) {
            // A click on the backdrop lands on the dialog element itself
            dialog.close('cancelled');
        }
    });
}

function needsConfirmation(element) {
    if (approved.has(element)) {
        approved.delete(element);

        return false;
    }

    return true;
}

document.addEventListener('click', (event) => {
    const element = event.target.closest('[data-confirm]:not(form), [data-history-back]');

    if (!element) {
        return;
    }

    if (element.dataset.historyBack !== undefined) {
        event.preventDefault();
        window.history.back();

        return;
    }

    if (needsConfirmation(element)) {
        event.preventDefault();
        ask(element);
    }
});

document.addEventListener('submit', (event) => {
    const form = event.target;

    if (form.dataset?.confirm && needsConfirmation(form)) {
        event.preventDefault();
        ask(form);
    }
});
