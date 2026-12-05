document.addEventListener('submit', async event => {
    const form = event.target.closest('[data-review-summary-form]');
    if (!form) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    const section = form.closest('[data-review-summary]');
    const button = form.querySelector('[type="submit"]');
    const label = form.querySelector('[data-review-summary-label]');
    const status = section.querySelector('[data-review-summary-status]');
    const result = section.querySelector('[data-review-summary-result]');
    const abort = new AbortController();
    const onNavigate = () => abort.abort();
    const timer = setTimeout(() => abort.abort(), 30000);
    document.addEventListener('livewire:navigating', onNavigate, { once: true });
    form.dataset.busy = 'true';
    button.disabled = true;
    label.textContent = 'Merangkum…';
    status.textContent = 'Sedang membaca komentar pembeli…';
    try {
        const response = await fetch(form.action, {
            method: 'POST', body: new FormData(form), signal: abort.signal,
            headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) throw new Error(response.status === 429 ? 'Tunggu sebentar sebelum mencoba lagi.'
            : response.status === 419 ? 'Sesi berakhir. Muat ulang halaman.' : payload.message || 'Ringkasan belum tersedia. Coba lagi.');
        if (typeof payload.summary !== 'string' || typeof payload.next_step !== 'string' || !Number.isInteger(payload.sample_count)
            || payload.sample_count < 1 || payload.sample_count > 20 || !Array.isArray(payload.evidence) || payload.evidence.length < 1
            || !payload.evidence.every(item => typeof item?.label === 'string' && typeof item?.url === 'string'
                && new URL(item.url, location.origin).origin === location.origin)) throw new Error('Ringkasan belum valid. Coba lagi.');
        if (!section.isConnected || abort.signal.aborted) return;
        const summary = document.createElement('p');
        summary.textContent = payload.summary;
        result.replaceChildren(summary);
        if (payload.next_step) {
            const next = document.createElement('p');
            const title = document.createElement('strong');
            title.textContent = 'Yang bisa dicoba: ';
            next.append(title, document.createTextNode(payload.next_step));
            result.append(next);
        }
        const sources = document.createElement('div');
        sources.className = 'flex flex-wrap gap-x-4 gap-y-2 text-xs';
        sources.setAttribute('aria-label', 'Ulasan acuan ringkasan');
        for (const item of payload.evidence) {
            const link = document.createElement('a');
            link.href = item.url;
            link.textContent = item.label;
            link.className = 'text-primary underline underline-offset-4';
            sources.append(link);
        }
        result.append(sources);
        result.hidden = false;
        status.textContent = '';
    } catch (error) {
        if (section.isConnected) status.textContent = error.name === 'AbortError' ? 'Waktu tunggu habis. Silakan coba lagi.'
            : error instanceof TypeError ? 'Koneksi terganggu. Silakan coba lagi.' : error.message;
    } finally {
        clearTimeout(timer);
        document.removeEventListener('livewire:navigating', onNavigate);
        delete form.dataset.busy;
        button.disabled = false;
        label.textContent = result.hidden ? 'Ringkas dengan AI' : 'Perbarui ringkasan';
    }
});
