// Sidebar filter katalog: kirim otomatis saat berubah + slider harga ganda (dari prototipe).
const form = document.querySelector('[data-filter-form]');

if (form) {
    const fmt = (n) => 'Rp ' + Number(n).toLocaleString('id-ID');
    const range = form.querySelector('[data-price-range]');
    const [min, max] = range.querySelectorAll('input');
    const fill = range.querySelector('[data-fill]');

    const update = (src) => {
        let a = +min.value, b = +max.value;
        if (a > b) { if (src === min) { min.value = a = b; } else { max.value = b = a; } }
        const lo = +min.min, hi = +min.max;
        fill.style.left = ((a - lo) / (hi - lo)) * 100 + '%';
        fill.style.right = 100 - ((b - lo) / (hi - lo)) * 100 + '%';
        form.querySelector('[data-min-label]').textContent = fmt(a);
        form.querySelector('[data-max-label]').textContent = fmt(b);
    };

    min.addEventListener('input', () => update(min));
    max.addEventListener('input', () => update(max));
    update();

    // Ujung slider tidak perlu ikut URL
    form.addEventListener('formdata', (e) => {
        if (+min.value <= +min.min) e.formData.delete('min');
        if (+max.value >= +max.max) e.formData.delete('max');
    });
    form.addEventListener('change', () => form.requestSubmit());
    form.querySelector('[data-filter-submit]').hidden = true;
}
