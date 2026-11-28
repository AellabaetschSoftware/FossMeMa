/**
 * Small page actions without inline JavaScript (Content-Security-Policy):
 * - `data-confirm="Question?"` on a form or button asks before the action runs
 * - `data-history-back` on a button goes back one page
 */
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

    if (!window.confirm(element.dataset.confirm)) {
        event.preventDefault();
    }
});

document.addEventListener('submit', (event) => {
    const message = event.target.dataset?.confirm;

    if (message && !window.confirm(message)) {
        event.preventDefault();
    }
});
