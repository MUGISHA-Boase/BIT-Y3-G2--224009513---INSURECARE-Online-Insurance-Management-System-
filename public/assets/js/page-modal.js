(() => {
    const dialog = document.getElementById('pageModal');
    const title = document.getElementById('pageModalTitle');
    const body = document.getElementById('pageModalBody');

    if (!(dialog instanceof HTMLDialogElement) || !title || !body) {
        return;
    }

    const modalPages = new Set([
        'create-client',
        'edit-client',
        'view-client',
        'admin-create-client',
        'admin-edit-client',
        'create-policy',
        'edit-policy',
        'view-policy',
        'purchase-policy',
        'create-claim',
        'edit-claim',
        'view-claim',
        'create-payment',
        'admin-create-manager',
        'admin-edit-manager'
    ]);

    let activeUrl = '';
    let isSubmitting = false;

    const showError = (message, destination) => {
        body.replaceChildren();
        const paragraph = document.createElement('p');
        paragraph.className = 'page-modal-error';
        paragraph.setAttribute('role', 'alert');
        paragraph.textContent = message;
        body.append(paragraph);

        if (destination) {
            const link = document.createElement('a');
            link.href = destination;
            link.textContent = 'Open this page';
            body.append(link);
        }
    };

    const renderPage = (html, responseUrl) => {
        const parsed = new DOMParser().parseFromString(html, 'text/html');
        const pageMain = parsed.querySelector('main');
        if (!pageMain) {
            throw new Error('The requested page did not contain its main content.');
        }

        title.textContent = pageMain.querySelector('h1')?.textContent.trim()
            || parsed.title
            || 'Details';
        body.innerHTML = pageMain.outerHTML;
        activeUrl = responseUrl;
    };

    const openPage = async (url) => {
        activeUrl = url.href;
        dialog.showModal();
        title.textContent = 'Loading';
        body.textContent = 'Loading...';

        try {
            const response = await fetch(url.href, {
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) {
                throw new Error(`The page could not be loaded (${response.status}).`);
            }

            const responseUrl = new URL(response.url);
            if (responseUrl.searchParams.get('page') !== url.searchParams.get('page')) {
                window.location.assign(responseUrl.href);
                return;
            }
            renderPage(await response.text(), responseUrl.href);
        } catch (error) {
            showError(error.message || 'The page could not be loaded.', url.href);
        }
    };

    dialog.addEventListener('click', (event) => {
        if (event.target === dialog) {
            dialog.close();
        }
        if (event.target.closest('.page-modal-close')) {
            dialog.close();
        }
    });

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link || link.target || link.hasAttribute('download')) {
            return;
        }

        const url = new URL(link.href, window.location.href);
        if (url.origin !== window.location.origin) {
            return;
        }

        if (dialog.contains(link) && /^(cancel|back|close)(\b| to\b)/i.test(link.textContent.trim())) {
            event.preventDefault();
            dialog.close();
            return;
        }

        if (!modalPages.has(url.searchParams.get('page'))) {
            return;
        }

        event.preventDefault();
        openPage(url);
    });

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || !dialog.contains(form)) {
            return;
        }

        event.preventDefault();
        if (isSubmitting) {
            return;
        }

        isSubmitting = true;
        const submitButton = event.submitter;
        if (submitButton instanceof HTMLButtonElement) {
            submitButton.disabled = true;
        }

        try {
            const formData = new FormData(form);
            if (submitButton?.name) {
                formData.append(submitButton.name, submitButton.value);
            }
            const action = form.getAttribute('action')
                ? new URL(form.getAttribute('action'), activeUrl).href
                : activeUrl;
            const response = await fetch(action, {
                method: (form.method || 'POST').toUpperCase(),
                body: formData,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            });
            if (!response.ok) {
                throw new Error(`The form could not be submitted (${response.status}).`);
            }

            const responseUrl = new URL(response.url);
            const currentPage = new URL(activeUrl).searchParams.get('page');
            if (responseUrl.searchParams.get('page') !== currentPage) {
                dialog.close();
                window.location.reload();
                return;
            }

            const html = await response.text();
            const parsed = new DOMParser().parseFromString(html, 'text/html');
            const pageMain = parsed.querySelector('main');
            if (!pageMain?.querySelector('form')) {
                dialog.close();
                window.location.reload();
                return;
            }
            renderPage(html, responseUrl.href);
        } catch (error) {
            showError(error.message || 'The form could not be submitted.', activeUrl);
        } finally {
            isSubmitting = false;
        }
    });
})();
