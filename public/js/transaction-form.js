
(() => {
    const form = document.querySelector('[data-transaction-form]');
    if (!form) return;

    const dialog = form.closest('[data-transaction-dialog]');
    const steps = [...form.querySelectorAll('[data-transaction-step]')];
    const progress = form.querySelector('[data-transaction-progress]');
    const back = form.querySelector('[data-transaction-back]');
    const next = form.querySelector('[data-transaction-next]');
    const save = form.querySelector('[data-transaction-submit]');
    const proof = form.elements.proof;
    const proofStatus = form.querySelector('[data-proof-status]');
    const targetBytes = 200 * 1024;
    let step = Number(form.dataset.errorStep);
    let processing = false;
    let ready = false;
    let opener;

    form.noValidate = true;

    const visibleSteps = () => steps.filter((section) =>
        !section.dataset.showFor || section.dataset.showFor === form.elements.type.value);

    function render(moveFocus = false) {
        const type = form.elements.type.value;
        const available = visibleSteps();
        if (!available.includes(steps[step - 1])) step = 1;

        for (const section of steps) {
            section.hidden = Number(section.dataset.transactionStep) !== step;
        }

        for (const section of form.querySelectorAll('[data-show-for]')) {
            const relevant = section.dataset.showFor.split(',').includes(type);
            if (!section.dataset.transactionStep) section.hidden = !relevant;
            for (const input of section.querySelectorAll('[data-required]')) {
                input.disabled = !relevant;
                input.required = relevant;
            }
        }

        const category = form.elements.category_id;
        for (const option of category.querySelectorAll('[data-category-type]')) {
            option.hidden = option.disabled = option.dataset.categoryType !== type;
        }
        if (category.selectedOptions[0]?.disabled) category.value = '';

        progress.hidden = false;
        progress.textContent = `Langkah ${available.indexOf(steps[step - 1]) + 1} dari ${available.length}`;
        back.hidden = step === 1;
        next.hidden = step === 3;
        save.hidden = step !== 3;

        if (moveFocus) {
            const legend = steps[step - 1].querySelector('legend');
            legend.tabIndex = -1;
            legend.focus();
        }
    }

    function currentStepIsValid() {
        const from = form.elements.from_method;
        const to = form.elements.to_method;
        to.setCustomValidity(!to.disabled && to.value && from.value === to.value
            ? 'Metode tujuan harus berbeda dari metode asal.'
            : '');

        const invalid = steps[step - 1].querySelector(':is(input, select, textarea):invalid');
        return !invalid || invalid.reportValidity();
    }

    function advance(direction) {
        const available = visibleSteps();
        const destination = available[available.indexOf(steps[step - 1]) + direction];
        if (destination) {
            step = Number(destination.dataset.transactionStep);
            render(true);
        }
    }

    if (dialog && typeof dialog.showModal === 'function') {
        for (const link of document.querySelectorAll('[data-open-transaction]')) {
            link.addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.altKey || event.shiftKey) return;
                event.preventDefault();
                opener = link;
                dialog.showModal();
                render(true);
            });
        }
        for (const button of form.closest('dialog').querySelectorAll('[data-close-transaction]')) {
            button.addEventListener('click', () => {
                if (!processing) dialog.close();
            });
        }
        dialog.addEventListener('cancel', (event) => {
            if (processing) event.preventDefault();
        });
        dialog.addEventListener('close', () => opener?.focus());
        if (dialog.hasAttribute('data-reopen')) {
            dialog.showModal();
            render(true);
        }
    }

    form.addEventListener('change', (event) => {
        if (event.target.name === 'type') render();
        if (event.target === proof) proofStatus.textContent = '';
    });
    back.addEventListener('click', () => advance(-1));
    next.addEventListener('click', () => {
        if (currentStepIsValid()) advance(1);
    });

    async function compress(file) {
        const bitmap = await createImageBitmap(file);
        try {
            const canvas = document.createElement('canvas');
            const context = canvas.getContext('2d', { alpha: false });
            const size = Math.max(bitmap.width, bitmap.height);
            for (let scale = Math.min(1, 1800 / size); scale >= Math.min(1, 240 / size); scale *= .75) {
                canvas.width = Math.max(1, Math.round(bitmap.width * scale));
                canvas.height = Math.max(1, Math.round(bitmap.height * scale));
                context.fillStyle = '#fff';
                context.fillRect(0, 0, canvas.width, canvas.height);
                context.drawImage(bitmap, 0, 0, canvas.width, canvas.height);
                for (const quality of [.86, .72, .58, .44]) {
                    const image = await new Promise((resolve) => canvas.toBlob(resolve, 'image/jpeg', quality));
                    if (image && image.size <= targetBytes) return image;
                }
            }
        } finally {
            bitmap.close();
        }
        return null;
    }

    form.addEventListener('submit', async (event) => {
        if (ready) return;
        if (processing || !currentStepIsValid() || step !== 3) {
            event.preventDefault();
            if (!processing && step !== 3 && currentStepIsValid()) advance(1);
            return;
        }
        const file = proof.files[0];
        if (!file || file.size <= targetBytes || !['image/jpeg', 'image/png', 'image/webp'].includes(file.type)) return;

        event.preventDefault();
        processing = true;
        save.disabled = back.disabled = proof.disabled = true;
        proofStatus.textContent = 'Mengompres bukti…';
        try {
            const image = await compress(file);
            if (image) {
                const files = new DataTransfer();
                files.items.add(new File([image], 'bukti.jpg', { type: 'image/jpeg' }));
                proof.files = files.files;
            }
        } catch {
            // PHP can compress the original when the browser cannot replace it.
        } finally {
            proof.disabled = false;
            processing = false;
        }
        proofStatus.textContent = 'Menyimpan transaksi…';
        ready = true;
        form.requestSubmit();
    });

    render();
})();

