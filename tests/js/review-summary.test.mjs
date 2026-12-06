import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../resources/js/review-summary.js', import.meta.url), 'utf8');
const payload = {
    summary: 'Pembeli menyoroti kemasan.', next_step: 'Periksa kemasan sebelum mengirim.',
    sample_count: 4, evidence: [{ label: 'Pesanan #1 · 4/5', url: 'http://localhost/pesanan/1#ulasan' }],
};
const success = () => ({ ok: true, json: async () => payload });

function setup(fetch) {
    const callbacks = new Map();
    const button = { disabled: false };
    const label = { textContent: '' };
    const status = { textContent: '' };
    const element = () => ({ children: [], hidden: true, setAttribute() {}, textContent: '',
        append(...items) { this.children.push(...items); }, replaceChildren(...items) { this.children = items; } });
    const result = element();
    const section = { isConnected: true, querySelector: selector => selector.includes('status') ? status : result };
    const form = { dataset: {}, action: '/summary', closest: selector => selector.includes('form') ? form : section,
        querySelector: selector => selector.includes('label') ? label : button };
    vm.runInNewContext(source, {
        document: { addEventListener: (name, callback) => callbacks.set(name, callback), removeEventListener() {},
            createElement: element, createTextNode: text => ({ textContent: text }) },
        fetch, FormData: class {}, AbortController, TypeError, URL, location: { origin: 'http://localhost' }, setTimeout, clearTimeout,
    });
    return { button, label, status, result, section,
        submit: () => callbacks.get('submit')({ target: form, preventDefault() {} }) };
}

test('summary renders as text with source links and can be refreshed', async () => {
    const ui = setup(async () => success());
    await ui.submit();
    assert.equal(ui.result.hidden, false);
    assert.equal(ui.result.children[0].textContent, payload.summary);
    assert.equal(ui.result.children[2].children[0].href, payload.evidence[0].url);
    assert.equal(ui.button.disabled, false);
    assert.equal(ui.label.textContent, 'Perbarui ringkasan');
    assert.equal(ui.status.textContent, '');
    await ui.submit();
    assert.equal(ui.result.children.length, 3);
});

test('duplicate clicks send once and a failed refresh retains the previous summary', async () => {
    let attempts = 0;
    let release;
    const ui = setup(async () => {
        if (++attempts === 1) return success();
        await new Promise(resolve => { release = resolve; });
        return { ok: false, status: 503, json: async () => ({ message: 'Layanan belum tersedia.' }) };
    });
    await ui.submit();
    const request = ui.submit();
    await ui.submit();
    assert.equal(attempts, 2);
    assert.equal(ui.button.disabled, true);
    release();
    await request;
    assert.equal(ui.button.disabled, false);
    assert.equal(ui.result.children[0].textContent, payload.summary);
    assert.equal(ui.status.textContent, 'Layanan belum tersedia.');
});

test('HTTP errors, invalid summaries and unsafe source links release the button for retry', async () => {
    for (const response of [
        { ok: false, status: 422, json: async () => ({ message: 'Belum ada komentar.' }) },
        { ok: false, status: 419, json: async () => ({}) },
        { ok: false, status: 429, json: async () => ({}) },
        { ok: true, json: async () => ({ summary: 'Bad shape' }) },
        { ok: true, json: async () => ({ ...payload, evidence: [{ label: 'Unsafe', url: 'javascript:alert(1)' }] }) },
    ]) {
        const ui = setup(async () => response);
        await ui.submit();
        assert.equal(ui.button.disabled, false);
        assert.equal(ui.result.hidden, true);
        assert.equal(ui.label.textContent, 'Ringkas dengan AI');
        assert.ok(ui.status.textContent);
    }
});

test('network errors permit retry and detached panels do not render stale replies', async () => {
    const offline = setup(async () => { throw new TypeError('offline'); });
    await offline.submit();
    assert.equal(offline.button.disabled, false);
    assert.match(offline.status.textContent, /Koneksi terganggu/);
    let release;
    const ui = setup(() => new Promise(resolve => { release = resolve; }));
    const request = ui.submit();
    ui.section.isConnected = false;
    release(success());
    await request;
    assert.equal(ui.result.hidden, true);
    assert.equal(ui.button.disabled, false);
});
