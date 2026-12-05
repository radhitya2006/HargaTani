const initialized = new WeakSet();
const money = value => value === null || value === undefined ? '—' : `Rp${new Intl.NumberFormat('id-ID').format(value)}`;
const number = value => String(value).replace('.', ',');

function inputsOf(form) {
    const inputs = {};
    for (const [key, value] of new FormData(form)) {
        if (key === '_token') continue;
        const nested = /^rincian\[([a-z_]+)\]$/.exec(key);
        if (nested) (inputs.rincian ??= {})[nested[1]] = value;
        else inputs[key] = value;
    }
    return inputs;
}

function initialize() {
    const page = document.querySelector('[data-calculator-page]');
    if (!page || initialized.has(page)) return;
    initialized.add(page);
    const form = page.querySelector('[data-calculator-form]');
    const status = page.querySelector('[data-calculator-status]');
    const errors = page.querySelector('[data-calculator-errors]');
    const output = page.querySelector('[data-calculator-output]');
    const save = page.querySelector('[data-calculation-save]');
    const aiApply = page.querySelector('[data-calculator-ai-apply]');
    const csrf = form.elements.namedItem('_token').value;
    let pending;
    let timer;
    let revision = 0;
    function costMode() {
        const mode = form.querySelector('[name="mode"]:checked')?.value ?? 'sederhana';
        for (const section of form.querySelectorAll('[data-cost-mode]')) section.hidden = section.dataset.costMode !== mode;
    }
    function markChanged() {
        revision++;
        pending?.abort();
        if (save) save.querySelector('button').disabled = true;
        if (aiApply) aiApply.hidden = true;
        if (!output.hidden) status.textContent = 'Isian berubah. Memperbarui hasil…';
    }
    function showErrors(data) {
        errors.replaceChildren();
        const messages = Object.values(data?.errors ?? {}).flat();
        for (const message of messages.length ? messages : [data?.message ?? 'Perhitungan belum tersedia. Periksa isian dan koneksi Anda.']) {
            const item = document.createElement('p'); item.textContent = message; errors.append(item);
        }
        errors.hidden = false;
        status.textContent = 'Hasil sebelumnya belum mengikuti isian ini.';
    }
    function render(data) {
        for (const node of page.querySelectorAll('[data-result]')) {
            const path = node.dataset.result.split('.');
            const value = path.reduce((object, key) => object?.[key], data.analysis);
            const key = path.at(-1);
            node.textContent = value === null || value === undefined ? '—'
                : ['weight', 'breakEvenKg'].includes(key) ? `${number(value)} kg`
                : key === 'margin' ? `${number(value)}%` : money(value) + (path.length === 1 ? ' /kg' : '');
        }
        const latest = data.reference?.latest;
        page.querySelector('[data-reference-name]').textContent = `${data.referenceName} · ${form.elements.komoditas.selectedOptions[0]?.textContent ?? ''}`;
        page.querySelector('[data-reference-price]').textContent = latest ? `${money(latest.price)} /kg` : 'Belum ada harga referensi untuk komoditas ini.';
        page.querySelector('[data-reference-date]').textContent = latest
            ? new Intl.DateTimeFormat('id-ID',{dateStyle:'long', timeZone:'UTC'}).format(new Date(`${latest.date.slice(0,10)}T00:00:00Z`)) : '';
        page.querySelector('[data-reference-stale]').hidden = !data.reference?.isStale;
        const difference = latest ? data.analysis.suggestedPrice - latest.price : null;
        page.querySelector('[data-reference-difference]').textContent = difference === null ? '' : difference === 0
            ? 'Harga usulan sama dengan harga referensi.'
            : `Harga usulan ${money(Math.abs(difference))}/kg lebih ${difference > 0 ? 'tinggi' : 'rendah'} dari harga referensi.`;
        page.querySelector('[data-calculator-empty]').hidden = true;
        output.hidden = false;
        if (save) { save.elements.calculation.value = JSON.stringify(data.inputs); save.querySelector('button').disabled = false; }
    }
    async function calculate(manual = false) {
        const currentRevision = revision;
        pending?.abort();
        pending = new AbortController();
        status.textContent = 'Menghitung…';
        errors.hidden = true;
        form.setAttribute('aria-busy','true');
        try {
            const response = await fetch(form.action, {method:'POST', body:new FormData(form), headers:{Accept:'application/json'}, signal:pending.signal});
            const data = await response.json().catch(()=>null);
            if (currentRevision !== revision) return;
            if (!response.ok || !data?.analysis) { showErrors(data); return; }
            render(data);
            status.textContent = 'Hasil sesuai dengan isian saat ini.';
            if (manual && innerWidth < 1200) page.querySelector('[data-calculator-results]').scrollIntoView({block:'start',behavior:'instant'});
        } catch (error) { if (error.name !== 'AbortError' && currentRevision === revision) showErrors({message:'Koneksi terputus. Hasil belum diperbarui; isian tetap tersimpan di halaman ini.'}); }
        finally { if (currentRevision === revision) form.removeAttribute('aria-busy'); }
    }
    form.addEventListener('submit', event => {event.preventDefault(); clearTimeout(timer); calculate(true);});
    const changed = () => {costMode(); markChanged(); clearTimeout(timer); timer = setTimeout(()=>calculate(), 600);};
    form.addEventListener('input', changed);
    form.addEventListener('change', changed);
    for (const button of form.querySelectorAll('[data-scenario-preset]')) button.addEventListener('click',()=>{
        for (const name of ['ubah_harga_persen','ubah_biaya_persen','ubah_hasil_persen','biaya_tambahan']) form.elements.namedItem(name).value = '0';
        const fields = {harga:'ubah_harga_persen',hasil:'ubah_hasil_persen',biaya:'ubah_biaya_persen'};
        const key = button.dataset.scenarioPreset;
        if (fields[key]) form.elements.namedItem(fields[key]).value = key === 'biaya' ? '10' : '-10';
        changed();
    });
    costMode();
    const ai = page.querySelector('[data-calculator-assistant]');
    const aiForm = ai.querySelector('[data-calculator-ai-form]');
    if (aiForm) aiForm.hidden = false;
    let proposed;
    aiForm?.addEventListener('submit', async event => {
        event.preventDefault();
        const task = event.submitter?.value ?? 'explain';
        const aiStatus = ai.querySelector('[data-calculator-ai-status]');
        const answer = ai.querySelector('[data-calculator-ai-answer]');
        const question = aiForm.elements.question.value.trim();
        if (task !== 'explain' && !question) { aiStatus.textContent = 'Tulis pertanyaan atau rincian biaya terlebih dahulu.'; return; }
        const currentRevision = revision;
        for (const button of aiForm.querySelectorAll('button')) button.disabled = true;
        aiApply.hidden = true;
        answer.hidden = true;
        aiStatus.textContent = 'AI sedang membaca rincian…';
        try {
            const response = await fetch(ai.dataset.url, {method:'POST',headers:{Accept:'application/json','Content-Type':'application/json','X-CSRF-TOKEN':csrf},
                body:JSON.stringify({task,question,calculation:JSON.stringify(inputsOf(form))})});
            const data = await response.json().catch(()=>null);
            if (currentRevision !== revision) { aiStatus.textContent = 'Isian berubah saat AI memproses. Minta bantuan ulang untuk isian terbaru.'; return; }
            if (!response.ok || !data?.text) {
                aiStatus.textContent = response.status === 429 ? 'Batas permintaan tercapai. Coba lagi dalam satu menit.'
                    : Object.values(data?.errors ?? {}).flat()[0] ?? data?.message ?? 'AI belum tersedia. Gunakan perhitungan manual.';
                return;
            }
            const labels = {mode:'Mode biaya',komoditas:'Komoditas',daerah:'Wilayah',biaya_panen:'Total biaya (Rp)',jumlah_kg:'Berat panen (kg)',tambahan_keuntungan:'Tambahan terhadap biaya (%)',harga_jual:'Harga jual (Rp/kg)',susut_persen:'Susut (%)',bentuk_hasil:'Bentuk hasil',rendemen_persen:'Rendemen (%)',ubah_harga_persen:'Perubahan harga (%)',ubah_biaya_persen:'Perubahan biaya (%)',ubah_hasil_persen:'Perubahan hasil (%)',biaya_tambahan:'Biaya tambahan (Rp)'};
            const changes = Object.entries(data.changes ?? {}).map(([key,value])=>{
                const field = form.elements.namedItem(key);
                const display = key === 'mode' ? (value === 'sederhana' ? 'Total biaya' : 'Rincian biaya')
                    : field instanceof HTMLSelectElement ? [...field.options].find(option=>option.value===value)?.textContent ?? value : value;
                return `${labels[key] ?? key}: ${display}`;
            });
            answer.textContent = data.text + (changes.length ? '\n\nUsulan isian untuk diperiksa:\n'+changes.join('\n') : '');
            answer.hidden = false;
            aiStatus.textContent = 'Penjelasan AI memakai hasil hitung HargaTani.';
            proposed = data.inputs;
            aiApply.hidden = task === 'explain';
        } catch { aiStatus.textContent = 'Koneksi AI terputus. Kalkulator manual tetap dapat digunakan.'; }
        finally { for (const button of aiForm.querySelectorAll('button')) button.disabled = false; }
    });
    aiApply?.addEventListener('click',()=>{
        if (!proposed) return;
        for (const [key,value] of Object.entries(proposed)) {
            if (key === 'rincian') { for (const [item,amount] of Object.entries(value ?? {})) { const field = form.elements.namedItem(`rincian[${item}]`); if (field) field.value = amount ?? ''; } }
            else if (key === 'mode') { for (const field of form.querySelectorAll('[name="mode"]')) field.checked = field.value === value; }
            else { const field = form.elements.namedItem(key); if (field) field.value = value ?? ''; }
        }
        changed();
    });
}
initialize();
document.addEventListener('livewire:navigated', initialize);
document.addEventListener('submit',event=>{
    if (event.target.matches('[data-confirm-delete]') && !window.confirm('Hapus perhitungan ini dari riwayat?')) event.preventDefault();
});
