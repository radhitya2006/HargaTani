document.addEventListener('submit', async event => {
    const form = event.target.closest('[data-news-analysis-form]');
    if (!form) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    const section = form.closest('[data-news-impact]');
    const button = form.querySelector('button');
    const label = form.querySelector('[data-news-button-text]');
    const status = section.querySelector('[data-news-status]');
    const originalLabel = label.textContent;
    const controller = new AbortController();
    const timer = setTimeout(() => controller.abort(), 30000);
    form.dataset.busy = 'true'; button.disabled = true; section.setAttribute('aria-busy', 'true');
    label.textContent = 'Membaca konteks…';
    status.textContent = 'AI sedang membaca cuplikan dan acuan harga. Berita aslinya tetap bisa dibuka.';
    try {
        const response = await fetch(form.action, { method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: new FormData(form), signal: controller.signal });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(response.status === 429 ? 'Permintaan AI terlalu sering. Tunggu sebentar sebelum mencoba lagi.' : (payload.message || 'Analisis belum berhasil dimuat. Silakan coba lagi.'));
        if (typeof payload.html !== 'string') throw new Error('Penjelasan belum tersedia. Coba lagi sebentar.');
        // HTML is an escaped Blade partial rendered by this application's endpoint.
        section.querySelector('[data-news-result]').innerHTML = payload.html;
        section.querySelector('[data-news-result] h3')?.focus({ preventScroll: true });
        status.textContent = 'Analisis siap dibaca. Periksa juga tanggal, sumber berita, dan acuan harganya.';
        label.textContent = 'Periksa pembaruan analisis';
    } catch (error) {
        label.textContent = originalLabel;
        status.textContent = error.name === 'AbortError' ? 'Waktu analisis habis. Coba lagi; berita dan acuan harga tetap tersedia.' : error.message;
    } finally {
        clearTimeout(timer); delete form.dataset.busy; button.disabled = false; section.removeAttribute('aria-busy');
    }
});
