export function initializeFieldFlow() {
    const form = document.querySelector('[data-field-flow]');
    if (!form || form.dataset.flowReady) return;
    form.dataset.flowReady = 'true';
    form.noValidate = true;
    const panels = [...form.querySelectorAll('[data-field-step]')];
    const links = [...form.querySelectorAll('[data-field-step-link]')];
    const status = form.querySelector('[data-field-flow-status]');
    const previous = form.querySelector('[data-field-previous]');
    const next = form.querySelector('[data-field-next]');
    const save = form.querySelector('[data-field-save]');
    let current = Number(form.dataset.initialStep || 0);

    function validLocation() {
        try {
            const ring = JSON.parse(form.elements.polygon_geojson.value).coordinates[0];
            return ring.length >= 4 && new Set(ring.slice(0, -1).map(point => point.join(','))).size >= 3;
        } catch { return false; }
    }
    function validate(target) {
        if (target > 0 && !validLocation()) {
            show(0);
            status.textContent = 'Tandai minimal 3 sudut lahan pada peta sebelum melanjutkan.';
            return false;
        }
        if (target > 1) {
            const invalid = [...panels[1].querySelectorAll('input,select,textarea')].find(input => !input.checkValidity());
            if (invalid) { show(1); invalid.reportValidity(); return false; }
        }
        return true;
    }
    function review() {
        const values = [
            ['Nama lahan', form.elements.name.value],
            ['Tanaman', form.elements.crop_type.selectedOptions[0]?.textContent],
            ['Tanggal tanam', form.elements.planted_on.value],
            ['Kabupaten/kota', form.elements.district.value],
            ['Batas dan luas', form.querySelector('#polygon-summary').textContent],
            ['Catatan', form.elements.notes.value || 'Tidak ada catatan'],
        ];
        const list = form.querySelector('[data-field-review]');
        list.replaceChildren(...values.map(([label, value]) => {
            const item = document.createElement('div'), term = document.createElement('dt'), description = document.createElement('dd');
            term.textContent = label; description.textContent = value ?? '';
            item.append(term, description); return item;
        }));
    }
    function show(index, focus = false) {
        current = index;
        panels.forEach((panel, position) => { panel.hidden = position !== current; });
        links.forEach((link, position) => { if(position === current) link.setAttribute('aria-current','step'); else link.removeAttribute('aria-current'); });
        previous.hidden = current === 0; next.hidden = current === 2; save.hidden = current !== 2;
        next.textContent = current === 0 ? 'Lanjut ke informasi tanaman' : 'Periksa lahan';
        status.textContent = '';
        if (current === 2) review();
        if (current === 0) form.querySelector('[data-field-map-editor]')?.dispatchEvent(new Event('field-map:resize'));
        if (focus) panels[current].querySelector('h2')?.focus();
    }
    links.forEach((link, index) => link.addEventListener('click', () => { if(index < current || validate(index)) show(index, true); }));
    previous.addEventListener('click', () => show(Math.max(0, current - 1), true));
    next.addEventListener('click', () => { if(validate(current + 1)) show(current + 1, true); });
    form.addEventListener('submit', event => {
        if (current < 2) { event.preventDefault(); if(validate(current + 1)) show(current + 1, true); }
        else if (!validate(2)) event.preventDefault();
    });
    form.querySelector('[data-field-step-nav]').hidden = false;
    show(current);
}
