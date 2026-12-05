const initialized = new WeakSet();
function initialize() {
    const board = document.querySelector('[data-monitor-board]');
    if (!board || initialized.has(board)) return;
    initialized.add(board);
    const signedIn = board.dataset.authenticated === 'true';
    const key = `hargatani:favorites:${board.dataset.region}`;
    const filter = document.querySelector('[data-favorite-filter]');
    const rows = [...board.querySelectorAll('[data-commodity-row]')];
    const status = board.querySelector('[data-monitor-status]');
    if (filter) filter.disabled = false;
    let favorites = new Set();
    if (!signedIn) {
        try { const values = JSON.parse(localStorage.getItem(key) ?? '[]'); if (Array.isArray(values)) favorites = new Set(values.filter(v => typeof v === 'string')); } catch { /* Browser storage is optional. */ }
    }
    function setFavorite(row, favorite) {
        row.dataset.favorite = String(favorite);
        row.querySelector('[data-favorite-button]').setAttribute('aria-pressed', String(favorite));
        const input = row.querySelector('[name="favorite"]');
        if (input) input.value = favorite ? '0' : '1';
    }
    function applyFilter() {
        for (const row of rows) row.hidden = Boolean(filter?.checked && row.dataset.favorite !== 'true');
        board.querySelector('[data-favorites-empty]').hidden = rows.some(row => !row.hidden);
    }
    for (const row of rows) {
        if (!signedIn) setFavorite(row, favorites.has(row.dataset.commodityRow));
        const button = row.querySelector('[data-favorite-button]');
        button.hidden = false;
        (row.querySelector('[data-favorite-form]') ?? button).addEventListener(signedIn ? 'submit' : 'click', async event => {
            event.preventDefault();
            const desired = button.getAttribute('aria-pressed') !== 'true';
            status.textContent = '';
            button.disabled = true;
            try {
                if (signedIn) {
                    const form = row.querySelector('form');
                    const response = await fetch(form.action, {method:'POST', headers:{Accept:'application/json'}, body:new FormData(form)});
                    if (response.redirected || !response.ok) throw new Error('Favorit belum tersimpan. Periksa koneksi atau muat ulang sesi Anda.');
                    const data = await response.json();
                    setFavorite(row, data.favorite);
                } else {
                    desired ? favorites.add(row.dataset.commodityRow) : favorites.delete(row.dataset.commodityRow);
                    localStorage.setItem(key, JSON.stringify([...favorites]));
                    setFavorite(row, desired);
                }
                applyFilter();
                if (row.hidden) filter?.focus();
            } catch (error) { status.textContent = signedIn && error instanceof Error ? error.message : 'Favorit perangkat belum tersimpan. Aktifkan penyimpanan browser atau masuk ke akun.'; }
            finally { button.disabled = false; }
        });
    }
    filter?.addEventListener('change', applyFilter);
    applyFilter();
}
initialize();
document.addEventListener('livewire:navigated', initialize);
