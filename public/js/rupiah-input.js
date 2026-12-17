(() => {
    const rupiah = new Intl.NumberFormat('id-ID');

    const initialized = new WeakSet();

    function initialize(root) {
        for (const input of root.querySelectorAll('[data-rupiah]')) {
            if (initialized.has(input)) continue;
            initialized.add(input);
            const minimum = Number(input.dataset.minAmount ?? 0);
            const maximum = Number(input.dataset.maxAmount);

            function format(event) {
                const typed = input.value;
                const pasted = event?.inputType === 'insertFromPaste';
                const numeric = pasted ? typed.trim().replace(/^Rp\s*/i, '') : typed;
                const grouped = /^(?:[0-9]+|[0-9]{1,3}(?:\.[0-9]{3})+|[0-9]{1,3}(?:,[0-9]{3})+)$/;
                if ((pasted && !grouped.test(numeric)) || (!pasted && /[^0-9.]/.test(numeric))) {
                    input.setCustomValidity('Masukkan nominal rupiah bulat, misalnya 75.000.');
                    return;
                }

                const digitsBeforeCaret = typed.slice(0, input.selectionStart ?? typed.length).replace(/\D/g, '').length;
                const digits = numeric.replace(/\D/g, '');
                const formatted = digits.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

                if (formatted !== typed) {
                    input.value = formatted;
                    let position = 0;
                    let digitCount = 0;
                    while (position < formatted.length && digitCount < digitsBeforeCaret) {
                        if (formatted[position] !== '.') digitCount++;
                        position++;
                    }
                    input.setSelectionRange(position, position);
                }

                const amount = Number(digits);
                const outOfRange = digits !== '' && (amount < minimum || amount > maximum);
                input.setCustomValidity(outOfRange
                    ? 'Masukkan nominal antara Rp ' + rupiah.format(minimum) + ' dan Rp ' + rupiah.format(maximum) + '.'
                    : '');
            }

            input.addEventListener('input', format);
            format();
        }
    }

    initialize(document);
    document.addEventListener('rupiah:initialize', (event) => initialize(event.detail));
})();

