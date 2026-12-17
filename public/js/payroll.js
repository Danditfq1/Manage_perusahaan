(() => {
    const review = document.getElementById('hr-review-dialog');
    if (review && typeof review.showModal === 'function') {
        for (const link of document.querySelectorAll('[data-review-employee]')) {
            link.addEventListener('click', (event) => {
                if (event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) {
                    return;
                }

                event.preventDefault();
                review.querySelector('h2').textContent = link.dataset.reviewEmployee;
                review.querySelector('[data-review-pay]').href = link.href;
                review.querySelector('[data-review-advance]').href = link.href + '#kasbon';
                review.showModal();
            });
        }
    }

    const attendance = document.getElementById('hr-attendance-dialog');
    if (attendance) {
        const form = attendance.querySelector('[data-hr-attendance]');
        const remove = form.querySelector('[data-hr-delete]');

        for (const button of document.querySelectorAll('[data-hr-date]:enabled')) {
            button.addEventListener('click', () => {
                const data = button.dataset;
                const minutes = Number(data.overtime);
                const formattedDate = new Date(data.hrDate + 'T00:00:00').toLocaleDateString('id-ID', {
                    day: 'numeric', month: 'long', year: 'numeric',
                });

                attendance.querySelector('h2').textContent = 'Absensi ' + formattedDate;
                form.elements.date.value = data.hrDate;
                form.elements.work_units.value = data.units;
                form.elements.overtime_hours.value = Math.floor(minutes / 60);
                form.elements.overtime_minutes.value = minutes % 60;
                remove.hidden = data.existing !== '1';
                attendance.showModal();
            });
        }

        let confirmed = false;
        form.addEventListener('submit', async (event) => {
            if (confirmed || event.submitter !== remove) {
                return;
            }

            event.preventDefault();
            attendance.close();
            const result = window.Swal
                ? (await Swal.fire({
                    title: 'Hapus absensi?',
                    text: 'Kehadiran dan lembur pada tanggal ini akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus',
                    cancelButtonText: 'Batal',
                })).isConfirmed
                : window.confirm('Hapus absensi?');

            if (result) {
                confirmed = true;
                form.requestSubmit(remove);
            } else {
                attendance.showModal();
            }
        });
    }

    const payment = document.querySelector('[data-confirm-payroll]');
    if (payment) {
        const deduction = payment.elements.advance_deduction;
        const gross = BigInt(payment.dataset.payrollGross);
        const rupiah = new Intl.NumberFormat('id-ID');

        const updateNet = () => {
            const cut = BigInt(deduction.value.replace(/\D/g, '') || '0');
            const net = gross - cut;
            const label = 'Rp ' + rupiah.format(net >= 0n ? net : 0n);
            payment.querySelector('[data-payroll-net]').textContent = label;
            payment.dataset.payrollAmount = label;
        };

        deduction.addEventListener('input', updateNet);
        updateNet();
    }
})();

