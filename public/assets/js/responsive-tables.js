document.querySelectorAll('.table-responsive table').forEach((table) => {
    const headerRows = table.tHead?.rows;
    if (!headerRows || headerRows.length === 0) {
        return;
    }

    const labels = Array.from(headerRows[headerRows.length - 1].cells, (cell) =>
        cell.textContent.trim().replace(/\s+/g, ' ')
    );

    Array.from(table.tBodies).forEach((body) => {
        Array.from(body.rows).forEach((row) => {
            const cells = Array.from(row.cells);
            if (cells.length === 1 && cells[0].colSpan > 1) {
                return;
            }

            cells.forEach((cell, index) => {
                if (!cell.hasAttribute('data-label') && labels[index]) {
                    cell.dataset.label = labels[index];
                }
            });
        });
    });
});
