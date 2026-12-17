
(() => {
    const swal = window.Swal;
    const buttons = {
        popup: 'serajaya-alert',
        actions: 'serajaya-alert-actions',
        confirmButton: 'button button-primary',
        cancelButton: 'button button-secondary',
    };
    function confirmSubmission(form, options) {
        let awaitingConfirmation = false;

        form.addEventListener('submit', async (event) => {
            const dialog = typeof options === 'function' ? options() : options;
            if (!swal) {
                if (!window.confirm(dialog.titleText)) event.preventDefault();
                return;
            }

            event.preventDefault();
            if (awaitingConfirmation) return;
            awaitingConfirmation = true;

            try {
                const result = await swal.fire({
                    showCancelButton: true,
                    cancelButtonText: 'Batal',
                    focusCancel: true,
                    reverseButtons: true,
                    buttonsStyling: false,
                    customClass: buttons,
                    ...dialog,
                });

                if (result.isConfirmed) form.submit();
            } finally {
                awaitingConfirmation = false;
            }
        });
    }

    const logoutForm = document.querySelector('[data-confirm-logout]');
    if (logoutForm) {
        confirmSubmission(logoutForm, {
            titleText: 'Keluar dari Serajaya?',
            text: 'Kamu perlu masuk kembali untuk membuka ruang kerja.',
            icon: 'question',
            confirmButtonText: 'Keluar',
        });
    }

    for (const form of document.querySelectorAll('[data-confirm-category-delete]')) {
        confirmSubmission(form, {
            titleText: 'Hapus kategori?',
            text: 'Kategori “' + form.dataset.confirmCategoryDelete + '” akan dihapus.',
            icon: 'warning',
            confirmButtonText: 'Hapus',
            customClass: { ...buttons, confirmButton: 'button button-category-danger' },
        });
    }

    for (const form of document.querySelectorAll('[data-confirm-attendance]')) {
        confirmSubmission(form, {
            titleText: 'Simpan absensi?',
            text: 'Simpan pilihan kehadiran untuk ' + form.dataset.confirmAttendance + ' pada minggu yang dipilih.',
            icon: 'question',
            confirmButtonText: 'Simpan',
        });
    }

    for (const form of document.querySelectorAll('[data-confirm-payroll]')) {
        confirmSubmission(form, () => ({
            titleText: 'Catat pembayaran gaji?',
            text: form.dataset.confirmPayroll + ' · ' + form.dataset.payrollAmount,
            icon: 'question',
            confirmButtonText: 'Catat dibayar',
        }));
    }

    if (!swal) return;

    const errorNotice = document.querySelector('[data-sweet-alert="error"]');
    if (errorNotice) {
        const messages = [...errorNotice.querySelectorAll('li')].map((item) => item.textContent.trim());
        swal.fire({
            titleText: errorNotice.querySelector('strong')?.textContent.trim() ?? 'Periksa data',
            text: messages.join('\n'),
            icon: 'error',
            confirmButtonText: 'Kembali',
            buttonsStyling: false,
            customClass: {
                ...buttons,
                htmlContainer: 'serajaya-alert-messages',
            },
        });
        errorNotice.hidden = true;
        return;
    }

    const successNotice = document.querySelector('[data-sweet-alert="success"]');
    if (successNotice) {
        swal.fire({
            titleText: successNotice.textContent.trim(),
            icon: 'success',
            toast: true,
            position: 'top-end',
            showConfirmButton: false,
            showCloseButton: true,
            closeButtonAriaLabel: 'Tutup notifikasi',
            timer: 4500,
            timerProgressBar: true,
            customClass: { popup: 'serajaya-alert' },
        });
        successNotice.hidden = true;
    }
})();

