(() => {
    let pending;

    function openDialog(dialog, listUrl) {
        dialog.addEventListener('close', () => {
            dialog.remove();
            window.history.replaceState(null, '', listUrl);
        }, { once: true });

        for (const link of dialog.querySelectorAll('[data-dismiss-employee-dialog]')) {
            link.addEventListener('click', (event) => {
                event.preventDefault();
                dialog.close();
            });
        }

        document.dispatchEvent(new CustomEvent('rupiah:initialize', { detail: dialog }));
        dialog.showModal();
    }

    const initial = document.getElementById('hr-employee-dialog');
    if (initial) {
        openDialog(initial, initial.querySelector('[data-dismiss-employee-dialog]').href);
    }

    for (const link of document.querySelectorAll('[data-employee-dialog]')) {
        link.addEventListener('click', async (event) => {
            if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
                || typeof HTMLDialogElement.prototype.showModal !== 'function') {
                return;
            }

            event.preventDefault();
            pending?.abort();
            const request = new AbortController();
            pending = request;

            try {
                const url = new URL(link.href);
                url.searchParams.set('popup', '1');
                const response = await fetch(url, { signal: request.signal });
                if (!response.ok) throw new Error('Formulir tidak tersedia');

                const fragment = document.createElement('template');
                fragment.innerHTML = await response.text();
                if (request.signal.aborted) return;

                const dialog = fragment.content.querySelector('#hr-employee-dialog');
                if (!dialog) throw new Error('Formulir tidak ditemukan');

                const listUrl = window.location.href;
                document.body.append(dialog);
                window.history.replaceState(null, '', link.href);
                openDialog(dialog, listUrl);
            } catch (error) {
                if (!request.signal.aborted) window.location.assign(link.href);
            }
        });
    }
})();

