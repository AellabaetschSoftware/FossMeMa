/**
 * Tables with the class `table-stack` turn into one card per row as soon as they do not fit
 * their container (see `.table-stack.is-stacked` in app.css). Without JavaScript they simply scroll sideways.
 *
 * The cell labels come from the column headers, so the markup of the tables stays as it is.
 * The actions column has no label; its cells just hold the links and buttons.
 */
function addLabels(table) {
    const headings = Array.from(table.querySelectorAll('thead th')).map((th) => th.textContent.trim());

    table.querySelectorAll('tbody tr').forEach((row) => {
        let column = 0;

        row.querySelectorAll(':scope > td').forEach((cell) => {
            const label = headings[column];

            // Cells that span several columns (e.g. "no entries") and the actions column stay unlabeled
            if (cell.colSpan === 1 && label && label !== 'Aktionen') {
                cell.dataset.label = label;
            }

            column += cell.colSpan;
        });
    });
}

function update(table) {
    const container = table.parentElement;

    // Measure the table in its normal layout, then decide
    table.classList.remove('is-stacked');
    const fits = table.scrollWidth <= container.clientWidth;
    table.classList.toggle('is-stacked', !fits);
}

document.querySelectorAll('table.table-stack').forEach((table) => {
    addLabels(table);
    update(table);

    new ResizeObserver(() => update(table)).observe(table.parentElement);
});
