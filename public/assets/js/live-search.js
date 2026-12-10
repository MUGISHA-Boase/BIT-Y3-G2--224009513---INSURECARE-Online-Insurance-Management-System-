document.querySelectorAll('.search-form').forEach((form) => {
    const input = form.querySelector('[name="search"]');
    const table = document.querySelector('.table-responsive table');

    if (!input || !table || !table.tBodies.length) {
        return;
    }

    const body = table.tBodies[0];
    if (form.dataset.searchUrl) {
        const rows = Array.from(body.querySelectorAll('tr[data-search-id]'));
        const status = form.querySelector('[data-search-status]');
        const label = form.dataset.searchLabel || 'records';
        const emptyMessage = form.dataset.searchEmptyMessage || 'No matching records.';
        let emptyRow = body.querySelector('[data-search-empty]');
        let requestNumber = 0;
        let debounceTimer;

        const searchRemote = async () => {
            const currentRequest = ++requestNumber;
            const url = new URL(form.dataset.searchUrl, window.location.href);
            url.searchParams.set('search', input.value.trim());
            if (form.dataset.searchType) {
                url.searchParams.set('type', form.dataset.searchType);
            }

            if (status) {
                status.textContent = 'Searching…';
            }

            try {
                const response = await fetch(url, {
                    headers: { Accept: 'application/json' }
                });
                if (!response.ok) {
                    throw new Error(`Search request failed (${response.status}).`);
                }

                const result = await response.json();
                if (!Array.isArray(result.ids)) {
                    throw new Error('Search response was invalid.');
                }
                if (currentRequest !== requestNumber) {
                    return;
                }

                const matchedIds = new Set(result.ids.map(String));
                let visibleCount = 0;
                rows.forEach((row) => {
                    row.hidden = !matchedIds.has(row.dataset.searchId);
                    if (!row.hidden) {
                        visibleCount += 1;
                    }
                });

                if (visibleCount === 0) {
                    if (!emptyRow) {
                        emptyRow = document.createElement('tr');
                        emptyRow.dataset.searchEmpty = 'true';
                        const cell = document.createElement('td');
                        cell.colSpan = table.tHead?.rows[0]?.cells.length || 1;
                        cell.textContent = emptyMessage;
                        emptyRow.appendChild(cell);
                        body.appendChild(emptyRow);
                    }
                    emptyRow.hidden = false;
                } else if (emptyRow) {
                    emptyRow.hidden = true;
                }

                if (status) {
                    status.textContent = input.value.trim()
                        ? `${visibleCount} matching ${label}`
                        : '';
                }
            } catch (error) {
                if (currentRequest !== requestNumber) {
                    return;
                }
                if (status) {
                    status.textContent = 'Search failed. Please try again.';
                }
                console.error(`${label} live search failed:`, error);
            }
        };

        input.addEventListener('input', () => {
            window.clearTimeout(debounceTimer);
            debounceTimer = window.setTimeout(searchRemote, 200);
        });
        form.addEventListener('submit', (event) => {
            event.preventDefault();
            window.clearTimeout(debounceTimer);
            searchRemote();
        });
        return;
    }

    let emptyRow = null;

    const filterRows = () => {
        const query = input.value.trim().toLocaleLowerCase();
        const rows = Array.from(body.rows).filter((row) => {
            return !row.dataset.liveSearchEmpty && !row.querySelector('td[colspan]');
        });

        let visibleCount = 0;
        rows.forEach((row) => {
            const matches = row.textContent.toLocaleLowerCase().includes(query);
            row.hidden = !matches;
            if (matches) {
                visibleCount += 1;
            }
        });

        if (query && rows.length && visibleCount === 0) {
            if (!emptyRow) {
                emptyRow = document.createElement('tr');
                emptyRow.dataset.liveSearchEmpty = 'true';
                const cell = document.createElement('td');
                cell.colSpan = table.tHead?.rows[0]?.cells.length || 1;
                cell.textContent = 'No matching records.';
                emptyRow.appendChild(cell);
                body.appendChild(emptyRow);
            }
            emptyRow.hidden = false;
        } else if (emptyRow) {
            emptyRow.hidden = true;
        }
    };

    input.addEventListener('input', filterRows);
    form.addEventListener('submit', (event) => {
        event.preventDefault();
        filterRows();
    });

    filterRows();
});
