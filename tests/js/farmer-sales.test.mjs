import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import test from 'node:test';
import vm from 'node:vm';

const source = readFileSync(new URL('../../resources/js/farmer-sales.js', import.meta.url), 'utf8')
    .replace(/^import .*from 'chart.js';\r?\n/, '');

function deferred() {
    let resolve;
    const promise = new Promise(done => { resolve = done; });
    return { promise, resolve };
}

function element() {
    return {
        dataset: {}, children: [], scrollTop: 0, scrollHeight: 0, clientHeight: 0, textContent: '',
        replaceChildren(...children) { this.children.forEach(child => { child.parent = null; }); this.children = []; this.append(...children); },
        append(...children) { children.forEach(child => { child.parent = this; this.children.push(child); }); },
        remove() { if (this.parent) this.parent.children = this.parent.children.filter(child => child !== this); this.parent = null; },
        setAttribute() {},
        querySelector(selector) {
            for (const child of this.children) {
                if (child.className === selector.slice(1)) return child;
                const found = child.querySelector?.(selector);
                if (found) return found;
            }
            return null;
        },
    };
}

function chat(fetch, action = '/report/ai', timers = { setTimeout, clearTimeout }) {
    const listeners = new Map();
    let lastRequest;
    const input = { value: 'Kenapa penjualan turun?', readOnly: false, disabled: false, focus() {}, matches: () => true, closest: () => null };
    const send = { disabled: false, textContent: '' };
    const clear = { disabled: true, textContent: '', closest: () => section };
    const prompt = { disabled: false };
    const status = { textContent: '' };
    const output = element();
    const form = {
        dataset: {}, elements: { question: input }, action,
        closest: selector => selector === '[data-sales-ai-form]' ? form : section,
        querySelector: () => send,
    };
    const section = {
        isConnected: true,
        setAttribute() {},
        querySelector(selector) {
            if (selector === 'form' || selector === '[data-sales-ai-form]') return form;
            if (selector === '[data-sales-clear]') return clear;
            if (selector === '[data-sales-ai-status]') return status;
            if (selector === '[data-sales-ai-messages]') return output;
            if (selector === '.sales-ai-question') return output.querySelector(selector);
        },
        querySelectorAll: () => [send, prompt],
    };
    const document = {
        documentElement: {}, querySelectorAll: () => [],
        addEventListener(name, callback) { listeners.set(name, callback); },
        removeEventListener(name, callback) { if (listeners.get(name) === callback) listeners.delete(name); },
        createElement: element,
    };
    vm.runInNewContext(source, {
        document, fetch, Intl, TypeError, AbortController, ...timers,
        Chart: { register() {} }, CategoryScale: {}, Legend: {}, LineController: {},
        LineElement: {}, LinearScale: {}, PointElement: {}, Tooltip: {},
        FormData: class extends Map {
            constructor(form) { super([['question', form.elements.question.value]]); }
        }, MutationObserver: class { observe() {} },
    });
    form.requestSubmit = () => { lastRequest = listeners.get('submit')({ target: form, preventDefault() {} }); };
    input.form = form;
    const turns = () => output.children.filter(child => child.className === 'sales-ai-turn');
    const messages = () => {
        const latest = turns().at(-1);
        return latest ? [latest.children[0], ...latest.children[1].children] : [];
    };
    return {
        input, send, clear, form, status, output,
        get turns() { return turns(); },
        get messages() { return messages(); },
        submit: () => listeners.get('submit')({ target: form, preventDefault() {} }),
        reset: () => listeners.get('click')({ target: { closest: selector => selector === '[data-sales-clear]' ? clear : null } }),
        retry() {
            const button = messages().find(child => child.dataset?.salesRetry);
            assert.ok(button, 'a failed question has an explicit retry button');
            button.closest = () => section;
            listeners.get('click')({ target: { closest: selector => selector === '[data-sales-retry]' ? button : null } });
            return lastRequest;
        },
        key(options = {}) {
            listeners.get('keydown')({ target: input, key: 'Enter', preventDefault() {}, ...options });
            return lastRequest;
        },
    };
}

const success = text => ({ ok: true, json: async () => ({ text, evidence: [], supported: true }) });

test('composer stays editable while waiting and successful replies preserve the next draft', async () => {
    const pending = deferred();
    const ui = chat(() => pending.promise);
    const request = ui.submit();
    assert.equal(ui.input.value, '');
    assert.equal(ui.send.disabled, true);
    assert.equal(ui.input.readOnly, false);
    assert.equal(ui.input.disabled, false);
    assert.equal(ui.clear.disabled, false);
    assert.equal(ui.clear.textContent, 'Batalkan');
    ui.input.value = 'Bagaimana kontribusi produk saya?';
    pending.resolve(success('Penjualan tercatat menurun.'));
    await request;
    assert.equal(ui.send.disabled, false);
    assert.equal(ui.input.value, 'Bagaimana kontribusi produk saya?');
    assert.equal(ui.messages[1].textContent, 'Penjualan tercatat menurun.');
});

test('validation and failed services move questions out of the composer and offer retry', async () => {
    for (const code of [422, 503]) {
        let attempts = 0;
        const ui = chat(async () => ++attempts === 1
            ? { ok: false, status: code, json: async () => ({ message: 'Belum ada jawaban untuk laporan ini.' }) }
            : success('Jawaban tersedia.'));
        await ui.submit();
        assert.equal(ui.messages[0].textContent, 'Kenapa penjualan turun?');
        assert.equal(ui.messages[1].textContent, 'Belum ada jawaban untuk laporan ini.');
        assert.equal(ui.input.value, '');
        assert.equal(ui.send.disabled, false);
        await ui.retry();
        assert.equal(ui.messages[1].textContent, 'Jawaban tersedia.');
        assert.equal(ui.input.value, '');
    }
});

test('cancel unlocks immediately and stale replies cannot overwrite a newer request', async () => {
    const first = deferred();
    const second = deferred();
    let attempts = 0;
    let firstSignal;
    const ui = chat((url, options) => {
        if (++attempts === 1) { firstSignal = options.signal; return first.promise; }
        return second.promise;
    });
    const oldRequest = ui.submit();
    ui.input.value = 'Draf saat menunggu';
    ui.reset();
    assert.equal(firstSignal.aborted, true);
    assert.equal(ui.send.disabled, false);
    assert.equal(ui.input.value, 'Draf saat menunggu');
    ui.input.value = 'Pertanyaan baru';
    const newRequest = ui.submit();
    first.resolve(success('Jawaban lama'));
    await oldRequest;
    assert.equal(ui.send.disabled, true);
    assert.equal(ui.messages[0].textContent, 'Pertanyaan baru');
    second.resolve(success('Jawaban baru'));
    await newRequest;
    assert.equal(ui.send.disabled, false);
    assert.equal(ui.messages[1].textContent, 'Jawaban baru');
});

test('network failure releases controls and duplicate submits send only once', async () => {
    const pending = deferred();
    let attempts = 0;
    const ui = chat(async () => { attempts++; await pending.promise; throw new TypeError('offline'); });
    const request = ui.submit();
    await ui.submit();
    assert.equal(attempts, 1);
    pending.resolve();
    await request;
    assert.equal(ui.send.disabled, false);
    assert.equal(ui.input.readOnly, false);
    assert.equal(ui.input.value, '');
    assert.match(ui.messages[1].textContent, /Koneksi terganggu/);
});

for (const action of ['/petani/dashboard/analisis-ai', '/petani/produk/3/performa/analisis-ai']) {
    test(`${action}: all six turns and their evidence remain visible until reset`, async () => {
        const sent = [];
        const ui = chat(async (url, options) => {
            sent.push(options.body);
            return { ok: true, json: async () => ({ supported: true, text: `Balasan ${sent.length}`, evidence: [
                { label: 'Penjualan', value: `Rp${sent.length}.000`, comparison: 'Rp0' },
            ] }) };
        }, action);
        for (let i = 1; i <= 6; i++) {
            ui.input.value = `Pertanyaan ${i}`;
            await ui.submit();
            assert.equal(ui.turns.length, i);
            for (let j = 1; j <= i; j++) {
                const turn = ui.turns[j - 1];
                assert.equal(turn.children[0].textContent, `Pertanyaan ${j}`);
                assert.equal(turn.children[1].children[0].textContent, `Balasan ${j}`);
                const evidence = turn.children[1].children[1];
                assert.equal(evidence.children[0].children[1].textContent, `Rp${j}.000`);
            }
        }
        // Only the recent context goes to Gemini; this must not truncate the visible transcript.
        assert.equal(sent[5].get('history[0][content]'), 'Pertanyaan 4');
        assert.equal(sent[5].get('history[3][content]'), 'Balasan 5');
        ui.reset();
        assert.equal(ui.turns.length, 0);
        assert.equal(ui.output.children[0].className, 'sales-ai-placeholder');
        assert.equal(ui.clear.disabled, true);
        ui.input.value = 'Percakapan baru';
        await ui.submit();
        assert.equal(ui.turns.length, 1);
        assert.equal(sent[6].has('history[0][content]'), false);
    });

    test(`${action}: pending and unsupported replies do not replace earlier turns`, async () => {
        const pending = deferred();
        let attempts = 0;
        const ui = chat(async () => ++attempts === 1 ? success('Jawaban pertama') : pending.promise, action);
        await ui.submit();
        ui.input.value = 'Pertanyaan kedua';
        const request = ui.submit();
        assert.equal(ui.turns.length, 2);
        assert.equal(ui.turns[0].children[1].children[0].textContent, 'Jawaban pertama');
        assert.match(ui.messages[1].textContent, /Mohon tunggu/);
        pending.resolve({ ok: true, json: async () => ({ supported: false, text: 'Gunakan Tanya Tani AI.', evidence: [] }) });
        await request;
        assert.equal(ui.turns.length, 2);
        assert.equal(ui.turns[0].children[1].children[0].textContent, 'Jawaban pertama');
        assert.equal(ui.messages[1].textContent, 'Gunakan Tanya Tani AI.');
    });

    test(`${action}: failure and retry append turns without erasing previous replies`, async () => {
        let attempts = 0;
        const ui = chat(async () => ++attempts === 2
            ? { ok: false, status: 503, json: async () => ({ message: 'AI gagal terhubung.' }) }
            : success('Jawaban tersedia.'), action);
        await ui.submit();
        ui.input.value = 'Pertanyaan gagal';
        await ui.submit();
        const failed = ui.turns[1];
        await ui.retry();
        assert.equal(ui.turns.length, 3);
        assert.equal(ui.turns[0].children[1].children[0].textContent, 'Jawaban tersedia.');
        assert.equal(failed.children[1].children[0].textContent, 'AI gagal terhubung.');
        assert.equal(ui.messages[0].textContent, 'Pertanyaan gagal');
        assert.equal(ui.messages[1].textContent, 'Jawaban tersedia.');
    });

    test(`${action}: repeated questions clear immediately for analysis, empty data and guidance`, async () => {
        const questions = [];
        const ui = chat(async (url, options) => {
            assert.equal(url, action);
            questions.push(options.body.get('question'));
            return { ok: true, json: async () => ({
                supported: questions.length === 1,
                text: questions.length === 2 ? 'Belum ada pesanan selesai untuk dianalisis. Pilih periode lain.'
                    : questions.length === 3 ? 'Gunakan Tanya Tani AI.' : 'Penjualan tercatat menurun.',
                evidence: [],
            }) };
        }, action);
        for (const question of ['Jelaskan laporan.', 'Kenapa belum terjual?', 'Bagaimana menanam cabai?', 'Apa yang berubah?']) {
            ui.input.value = question;
            const request = ui.submit();
            assert.equal(ui.input.value, '');
            assert.equal(ui.messages[0].textContent, question);
            await request;
            assert.equal(ui.input.value, '');
            assert.equal(ui.send.disabled, false);
        }
        assert.deepEqual(questions, ['Jelaskan laporan.', 'Kenapa belum terjual?', 'Bagaimana menanam cabai?', 'Apa yang berubah?']);
    });

    test(`${action}: retry preserves a new draft and resends the failed question`, async () => {
        const sent = [];
        const ui = chat(async (url, options) => {
            sent.push(options.body.get('question'));
            return sent.length === 1 ? { ok: false, status: 503, json: async () => ({ message: 'AI belum tersedia.' }) }
                : success('Jawaban siap.');
        }, action);
        await ui.submit();
        ui.input.value = 'Draf berikutnya';
        await ui.retry();
        assert.deepEqual(sent, ['Kenapa penjualan turun?', 'Kenapa penjualan turun?']);
        assert.equal(ui.input.value, 'Draf berikutnya');
    });

    test(`${action}: Enter sends but Shift+Enter and IME composition do not`, async () => {
        let attempts = 0;
        const ui = chat(async () => { attempts++; return success('Jawaban siap.'); }, action);
        ui.key({ shiftKey: true });
        ui.key({ isComposing: true });
        assert.equal(attempts, 0);
        assert.equal(ui.input.value, 'Kenapa penjualan turun?');
        await ui.key();
        assert.equal(attempts, 1);
        assert.equal(ui.input.value, '');
    });

    test(`${action}: session, throttling, validation and malformed responses leave an empty usable composer`, async () => {
        for (const response of [
            { ok: false, status: 419, json: async () => ({}) },
            { ok: false, status: 429, json: async () => ({}) },
            { ok: false, status: 422, json: async () => ({ errors: { question: ['Pertanyaan tidak valid.'] } }) },
            { ok: true, json: async () => { throw new SyntaxError('not JSON'); } },
            { ok: true, json: async () => ({ text: 'Invalid evidence', evidence: [{}] }) },
        ]) {
            const ui = chat(async () => response, action);
            await ui.submit();
            assert.equal(ui.input.value, '');
            assert.equal(ui.send.disabled, false);
            assert.equal(ui.input.readOnly, false);
            assert.ok(ui.messages.some(child => child.textContent === 'Kirim ulang'));
        }
    });

    test(`${action}: timeout releases controls, preserves a new draft and offers retry`, async () => {
        let expire;
        const ui = chat((url, options) => new Promise((resolve, reject) => {
            options.signal.addEventListener('abort', () => reject(Object.assign(new Error('timeout'), { name: 'AbortError' })));
        }), action, { setTimeout: callback => { expire = callback; return 1; }, clearTimeout() {} });
        const request = ui.submit();
        ui.input.value = 'Draf baru';
        expire();
        await request;
        assert.equal(ui.send.disabled, false);
        assert.equal(ui.input.value, 'Draf baru');
        assert.match(ui.messages[1].textContent, /waktu tunggu habis/);
        assert.ok(ui.messages.some(child => child.textContent === 'Kirim ulang'));
    });
}

test('a reply does not jump to the bottom while the user reads older messages', async () => {
    const pending = deferred();
    const ui = chat(() => pending.promise);
    ui.output.scrollHeight = 1000;
    ui.output.clientHeight = 200;
    const request = ui.submit();
    assert.equal(ui.output.scrollTop, 1000);
    ui.output.scrollTop = 10;
    pending.resolve(success('Jawaban siap.'));
    await request;
    assert.equal(ui.output.scrollTop, 10);
});

test('reply does not erase a newly typed draft even if identical to the sent question', async () => {
    const pending = deferred();
    const ui = chat(() => pending.promise);
    const request = ui.submit();
    ui.input.value = 'Kenapa penjualan turun?';
    pending.resolve(success('Jawaban siap.'));
    await request;
    assert.equal(ui.input.value, 'Kenapa penjualan turun?');
});

test('unsupported questions are sent and displayed as guidance without locking the next question', async () => {
    const ui = chat(async () => ({ ok: true, json: async () => ({
        supported: false, text: 'Gunakan Tanya Tani AI untuk pertanyaan pertanian umum.', evidence: [],
    }) }));
    ui.input.value = 'Bagaimana menanam cabai?';
    await ui.submit();
    assert.equal(ui.messages[0].textContent, 'Bagaimana menanam cabai?');
    assert.match(ui.messages[1].textContent, /Tanya Tani AI/);
    assert.equal(ui.status.textContent, 'Balasan panduan tersedia.');
    assert.equal(ui.send.disabled, false);
    assert.equal(ui.input.readOnly, false);
});
