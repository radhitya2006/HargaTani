const initializedForms = new WeakSet();

function initializeProductDescription() {
    const form = document.querySelector('[data-product-form][data-ai-description-url]');
    if (!form || initializedForms.has(form)) return;
    initializedForms.add(form);

    const url = form.dataset.aiDescriptionUrl;
    const csrf = form.dataset.aiDescriptionCsrf;
    const autoMode = form.dataset.aiDescriptionAuto === 'true';

    const nameInput = form.elements.namedItem('name');
    const commoditySelect = form.elements.namedItem('commodity');
    const districtSelect = form.elements.namedItem('district');
    const pickupInput = form.elements.namedItem('pickup_location');
    const harvestedInput = form.elements.namedItem('harvested_on');
    const priceInput = form.elements.namedItem('price_per_kg');
    const stockInput = form.elements.namedItem('stock_kg');
    const descriptionInput = form.elements.namedItem('description');
    const flagInput = form.querySelector('[data-ai-description-flag]');
    const triggerButton = form.querySelector('[data-ai-description-trigger]');
    const status = form.querySelector('[data-ai-description-status]');

    if (!descriptionInput || !triggerButton || !status || !flagInput) return;

    let pending = false;
    let userEdited = descriptionInput.value.trim() !== '' && flagInput.value !== '1';
    let lastAutoSignature = '';
    let debounceTimer = null;

    function setStatus(message, isError = false) {
        status.textContent = message;
        status.className = isError ? 'text-sm text-danger' : 'text-sm text-ink-muted';
    }

    function collectPayload() {
        return {
            name: nameInput?.value.trim() ?? '',
            commodity: commoditySelect?.value ?? '',
            district: districtSelect?.value || null,
            pickup_location: pickupInput?.value.trim() || null,
            harvested_on: harvestedInput?.value || null,
            price_per_kg: priceInput?.value ? Number.parseInt(priceInput.value, 10) || null : null,
            stock_kg: stockInput?.value.trim() || null,
        };
    }

    async function requestDescription({ automatic = false } = {}) {
        const payload = collectPayload();
        if ((automatic && payload.name.length < 3) || !payload.name || !payload.commodity) {
            if (!automatic) {
                setStatus('Isi nama produk dan pilih komoditas terlebih dahulu agar deskripsi dapat disusun.', true);
            }
            return;
        }

        const signature = JSON.stringify([
            payload.name,
            payload.commodity,
            payload.district,
            payload.pickup_location,
            payload.harvested_on,
        ]);

        if (automatic && signature === lastAutoSignature) {
            return;
        }

        if (!navigator.onLine) {
            if (!automatic) {
                setStatus('Anda sedang offline. Anda tetap dapat menulis deskripsi secara manual.', true);
            }
            return;
        }

        if (pending) return;
        pending = true;
        triggerButton.disabled = true;
        setStatus('Menyusun deskripsi produk otomatis…');

        try {
            const response = await fetch(url, {
                method: 'POST',
                headers: {
                    Accept: 'application/json',
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': csrf,
                },
                body: JSON.stringify(payload),
            });

            if (response.status === 401 || response.status === 419) {
                setStatus('Sesi berakhir. Muat ulang halaman sebelum menggunakan asisten AI.', true);
                return;
            }
            if (response.status === 429) {
                setStatus('Terlalu banyak permintaan AI. Tunggu sebentar atau tulis deskripsi secara manual.', true);
                return;
            }

            const data = await response.json().catch(() => null);
            if (!response.ok || typeof data?.description !== 'string') {
                setStatus(data?.message ?? 'Deskripsi AI belum tersedia. Silakan isi deskripsi secara manual.', true);
                return;
            }

            if (automatic && userEdited && descriptionInput.value.trim() !== '') {
                return;
            }

            lastAutoSignature = signature;
            descriptionInput.value = data.description;
            flagInput.value = data.ai_generated ? '1' : '0';
            userEdited = false;
            setStatus(data.notice ?? 'Deskripsi diisi otomatis oleh Gemini AI. Silakan tinjau atau ubah seperlunya.');
        } catch {
            setStatus('Gagal terhubung ke layanan AI. Silakan tulis deskripsi secara manual.', true);
        } finally {
            pending = false;
            triggerButton.disabled = false;
        }
    }

    function scheduleAutoDescription() {
        if (!autoMode || userEdited || descriptionInput.value.trim() !== '') return;

        window.clearTimeout(debounceTimer);
        debounceTimer = window.setTimeout(() => {
            if (!userEdited && descriptionInput.value.trim() === '') {
                requestDescription({ automatic: true });
            }
        }, 750);
    }

    descriptionInput.addEventListener('input', () => {
        if (descriptionInput.value.trim() === '') {
            userEdited = false;
            flagInput.value = '0';
        } else {
            userEdited = true;
            if (flagInput.value === '1') {
                // Keep attribution if farmer only refines AI text, unless cleared and rewritten.
            }
        }
    });

    triggerButton.addEventListener('click', () => {
        requestDescription({ automatic: false });
    });

    for (const field of [nameInput, commoditySelect, districtSelect, pickupInput, harvestedInput]) {
        field?.addEventListener('change', scheduleAutoDescription);
        if (field === nameInput || field === pickupInput) {
            field.addEventListener('input', scheduleAutoDescription);
        }
    }
}

initializeProductDescription();
document.addEventListener('DOMContentLoaded', initializeProductDescription);
document.addEventListener('livewire:navigated', initializeProductDescription);
