/**
 * Rich text editor for templates and letters (contenteditable `#editor`).
 *
 * The markup stays free of inline JavaScript (needed for the Content-Security-Policy):
 * - toolbar buttons carry `data-editor-command="bold"` (any document.execCommand name)
 * - the heading select carries `data-editor-block`
 * - placeholder buttons carry `.placeholder-insert` and `data-placeholder`
 * - the editor content is copied into the textarea `#body-hidden` when the form is submitted
 */
const editor = document.getElementById('editor');

if (editor) {
    let savedSelection = null;

    // Keep the cursor position while the focus is on a toolbar button
    document.addEventListener('selectionchange', () => {
        const selection = window.getSelection();

        if (selection.rangeCount > 0 && editor.contains(selection.anchorNode)) {
            savedSelection = selection.getRangeAt(0).cloneRange();
        }
    });

    document.querySelectorAll('[data-editor-command]').forEach((button) => {
        button.addEventListener('click', () => {
            document.execCommand(button.dataset.editorCommand, false, null);
            editor.focus();
        });
    });

    document.querySelectorAll('[data-editor-block]').forEach((select) => {
        select.addEventListener('change', () => {
            if (select.value) {
                document.execCommand('formatBlock', false, `<${select.value}>`);
                editor.focus();
            }

            select.value = '';
        });
    });

    document.querySelectorAll('.placeholder-insert').forEach((button) => {
        // Prevent the editor from losing the focus
        button.addEventListener('mousedown', (event) => event.preventDefault());

        button.addEventListener('click', (event) => {
            event.preventDefault();
            const selection = window.getSelection();

            if (savedSelection && editor.contains(savedSelection.startContainer)) {
                selection.removeAllRanges();
                selection.addRange(savedSelection);
            } else {
                // No cursor yet: insert at the end
                editor.focus();
                selection.selectAllChildren(editor);
                selection.collapseToEnd();
            }

            document.execCommand('insertText', false, button.dataset.placeholder);

            if (selection.rangeCount > 0) {
                savedSelection = selection.getRangeAt(0).cloneRange();
            }
        });
    });

    editor.closest('form')?.addEventListener('submit', () => {
        document.getElementById('body-hidden').value = editor.innerHTML;
    });
}
