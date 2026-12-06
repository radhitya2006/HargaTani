import { CategoryScale, Chart, Legend, LineController, LineElement, LinearScale, PointElement, Tooltip } from 'chart.js';

Chart.register(CategoryScale, Legend, LineController, LineElement, LinearScale, PointElement, Tooltip);

const money = new Intl.NumberFormat('id-ID', { style: 'currency', currency: 'IDR', maximumFractionDigits: 0 });
const compact = new Intl.NumberFormat('id-ID', { notation: 'compact', maximumFractionDigits: 1 });
const date = value => value ? new Intl.DateTimeFormat('id-ID', { day: 'numeric', month: 'short' }).format(new Date(value + 'T00:00:00')) : 'Tidak ada tanggal';
const charts = new Map();
const states = new WeakMap();
const histories = new WeakMap();
const requests = new WeakMap();
const pendingTurns = new WeakMap();
const PAGE_SIZE = 7;

function chartColors(canvas) {
    const styles = getComputedStyle(canvas);
    return [styles.getPropertyValue('--color-primary').trim() || '#286044', styles.getPropertyValue('--muted').trim() || '#78857c'];
}

function showTab(root, name) {
    root.querySelectorAll('[data-sales-tab]').forEach(tab => {
        const active = tab.dataset.salesTab === name;
        tab.setAttribute('aria-selected', String(active));
        tab.tabIndex = active ? 0 : -1;
    });
    root.querySelector('[data-sales-chart-wrap]').hidden = name !== 'chart';
    root.querySelector('[data-sales-table]').hidden = name !== 'table';
    if (name === 'chart') charts.get(root.querySelector('[data-sales-chart]'))?.resize();
}

function showPage(root, page) {
    const rows = [...root.querySelectorAll('[data-sales-day]')];
    const lastPage = Math.max(0, Math.ceil(rows.length / PAGE_SIZE) - 1);
    const current = Math.max(0, Math.min(lastPage, page));
    states.get(root).page = current;
    rows.forEach((row, index) => { row.hidden = index < current * PAGE_SIZE || index >= (current + 1) * PAGE_SIZE; });
    root.querySelector('[data-sales-page-status]').textContent = (current * PAGE_SIZE + 1) + '–' + Math.min(rows.length, (current + 1) * PAGE_SIZE) + ' dari ' + rows.length + ' hari';
    root.querySelector('[data-sales-page="-1"]').disabled = current === 0;
    root.querySelector('[data-sales-page="1"]').disabled = current === lastPage;
    root.querySelector('.sales-daily-scroll').scrollTop = 0;
}

function initializeSales() {
    for (const [canvas, chart] of charts) {
        if (!canvas.isConnected) { chart.destroy(); charts.delete(canvas); }
    }
    document.querySelectorAll('[data-sales-dashboard]').forEach(root => {
        // Chat must remain usable even if chart initialization fails.
        const section = root.querySelector('[data-sales-ai]');
        section.querySelector('[data-sales-prompts]').hidden = false;
        section.querySelector('[data-sales-clear]').hidden = false;
        setBusy(section, requests.has(section.querySelector('form')));
        if (!states.has(root)) states.set(root, { page: 0 });
        showPage(root, states.get(root).page);
        root.querySelector('[data-sales-pagination]').hidden = false;
        const canvas = root.querySelector('[data-sales-chart]');
        if (!charts.has(canvas)) {
            try {
                const rows = JSON.parse(canvas.dataset.salesChart);
                const [color, muted] = chartColors(canvas);
                const chart = new Chart(canvas, {
                    type: 'line',
                    data: {
                        labels: rows.map(row => row.day),
                        datasets: [
                            { label: 'Periode ini', data: rows.map(row => row.revenue), borderColor: color, backgroundColor: color, borderWidth: 2, pointRadius: 2 },
                            { label: 'Sebelumnya', data: rows.map(row => row.previous_revenue), borderColor: muted, backgroundColor: muted, borderWidth: 2, pointRadius: 1, borderDash: [5, 4] },
                        ],
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false, animation: false,
                        interaction: { mode: 'index', intersect: false },
                        scales: {
                            x: { title: { display: true, text: 'Urutan hari', color: muted }, ticks: { maxTicksLimit: 6, maxRotation: 0, color: muted }, grid: { display: false } },
                            y: { beginAtZero: true, ticks: { color: muted, callback: value => 'Rp ' + compact.format(value), maxTicksLimit: 5 } },
                        },
                        plugins: {
                            legend: { labels: { color: muted, boxWidth: 12 } },
                            tooltip: { callbacks: { label: context => date(context.datasetIndex === 0 ? rows[context.dataIndex].date : rows[context.dataIndex].previous_date) + ': ' + money.format(context.parsed.y) } },
                        },
                    },
                });
                charts.set(canvas, chart);
                showTab(root, 'chart');
            } catch {
                root.querySelector('[data-sales-tab="chart"]').disabled = true;
                showTab(root, 'table');
            }
        }
        root.querySelector('[data-sales-tabs]').hidden = false;
    });
}

function setBusy(section, busy) {
    const form = section.querySelector('[data-sales-ai-form]');
    section.querySelectorAll('[data-sales-question], [type="submit"]').forEach(button => { button.disabled = busy; });
    form.querySelector('[type="submit"]').textContent = busy ? 'Mengirim...' : 'Kirim';
    const clear = section.querySelector('[data-sales-clear]');
    clear.disabled = !busy && !section.querySelector('.sales-ai-question');
    clear.textContent = busy ? 'Batalkan' : 'Mulai baru';
    // Keep the composer editable while waiting, including when the provider is unavailable.
    form.elements.question.readOnly = false;
    form.elements.question.disabled = false;
    section.setAttribute('aria-busy', String(busy));
}

function appendQuestion(section, question) {
    const output = section.querySelector('[data-sales-ai-messages]');
    output.querySelector('.sales-ai-placeholder')?.remove();
    const turn = document.createElement('article');
    turn.className = 'sales-ai-turn';
    const questionText = document.createElement('p');
    questionText.className = 'sales-ai-question';
    questionText.textContent = question;
    const response = document.createElement('div');
    turn.append(questionText, response);
    output.append(turn);
    output.scrollTop = output.scrollHeight;
    return response;
}

function showAnswer(section, response, payload) {
    const output = section.querySelector('[data-sales-ai-messages]');
    const followLatest = output.scrollHeight - output.scrollTop - output.clientHeight < 60;
    const answer = document.createElement('p');
    answer.className = 'sales-ai-answer';
    answer.textContent = payload.text;
    // Update only this question's reply; previous turns remain available for scrolling.
    response.replaceChildren(answer);
    if (payload.retry) {
        const retry = document.createElement('button');
        retry.type = 'button';
        retry.className = 'sales-reset';
        retry.dataset.salesRetry = payload.retry;
        retry.textContent = 'Kirim ulang';
        response.append(retry);
    }
    if (payload.evidence.length) {
        const figures = document.createElement('dl');
        figures.className = 'sales-evidence';
        figures.setAttribute('aria-label', 'Angka acuan dari laporan');
        payload.evidence.forEach(fact => {
            const item = document.createElement('div');
            const label = document.createElement('dt');
            label.textContent = fact.label;
            const value = document.createElement('dd');
            value.textContent = fact.value;
            if (fact.comparison) {
                const previous = document.createElement('small');
                previous.textContent = 'Sebelumnya ' + fact.comparison;
                value.append(previous);
            }
            item.append(label, value);
            figures.append(item);
        });
        response.append(figures);
    }
    if (followLatest) output.scrollTop = output.scrollHeight;
}

document.addEventListener('change', event => {
    if (!event.target.matches('[data-sales-period]')) return;
    const custom = event.target.closest('form').querySelector('[data-sales-custom]');
    custom.hidden = event.target.value !== 'custom';
    custom.querySelectorAll('input').forEach(input => { input.disabled = custom.hidden; });
});

document.addEventListener('keydown', event => {
    if (event.target.matches('[data-sales-ai-form] textarea') && event.key === 'Enter' && !event.shiftKey && !event.isComposing) {
        event.preventDefault();
        event.target.form.requestSubmit();
        return;
    }
    const tab = event.target.closest('[data-sales-tab]');
    if (!tab || !['ArrowLeft', 'ArrowRight', 'Home', 'End'].includes(event.key)) return;
    event.preventDefault();
    const root = tab.closest('[data-sales-dashboard]');
    const tabs = [...root.querySelectorAll('[data-sales-tab]')].filter(item => !item.disabled);
    const next = ['Home', 'ArrowLeft'].includes(event.key) ? tabs[0] : tabs[tabs.length - 1];
    showTab(root, next.dataset.salesTab);
    next.focus();
});

document.addEventListener('click', event => {
    const tab = event.target.closest('[data-sales-tab]');
    if (tab) { showTab(tab.closest('[data-sales-dashboard]'), tab.dataset.salesTab); return; }
    const page = event.target.closest('[data-sales-page]');
    if (page) {
        const root = page.closest('[data-sales-dashboard]');
        showPage(root, states.get(root).page + Number(page.dataset.salesPage));
        return;
    }
    const clear = event.target.closest('[data-sales-clear]');
    if (clear) {
        const section = clear.closest('[data-sales-ai]');
        const form = section.querySelector('form');
        const wasBusy = Boolean(form.dataset.busy);
        requests.get(form)?.abort();
        requests.delete(form);
        delete form.dataset.busy;
        if (wasBusy) {
            const pending = pendingTurns.get(form);
            if (pending) showAnswer(section, pending.response, { text: 'Permintaan dibatalkan.', evidence: [], retry: pending.question });
            section.querySelector('[data-sales-ai-status]').textContent = 'Permintaan dibatalkan. Percakapan sebelumnya tetap tersedia.';
        } else {
            histories.delete(form);
            form.elements.question.value = '';
            section.querySelector('[data-sales-ai-status]').textContent = '';
            const placeholder = document.createElement('p');
            placeholder.className = 'sales-ai-placeholder';
            placeholder.textContent = 'Pilih pertanyaan atau tulis pertanyaan Anda.';
            section.querySelector('[data-sales-ai-messages]').replaceChildren(placeholder);
        }
        pendingTurns.delete(form);
        setBusy(section, false);
        form.elements.question.focus();
        return;
    }
    const retry = event.target.closest('[data-sales-retry]');
    if (retry) {
        const form = retry.closest('[data-sales-ai]').querySelector('form');
        if (form.dataset.busy) return;
        const draft = form.elements.question.value;
        form.elements.question.value = retry.dataset.salesRetry;
        form.requestSubmit();
        form.elements.question.value = draft;
        form.elements.question.focus();
        return;
    }
    const prompt = event.target.closest('[data-sales-question]');
    if (!prompt) return;
    const form = prompt.closest('[data-sales-ai]').querySelector('form');
    if (form.dataset.busy) return;
    form.elements.question.value = prompt.dataset.salesQuestion;
    form.requestSubmit();
});

document.addEventListener('submit', async event => {
    const form = event.target.closest('[data-sales-ai-form]');
    if (!form) return;
    event.preventDefault();
    if (form.dataset.busy) return;
    const section = form.closest('[data-sales-ai]');
    const question = form.elements.question.value.trim();
    if (!question) return;
    const status = section.querySelector('[data-sales-ai-status]');
    const history = histories.get(form) || [];
    const data = new FormData(form);
    // Sending moves the question into the conversation, including when the reply is a notice or error.
    form.elements.question.value = '';
    form.elements.question.focus();
    history.forEach((entry, index) => {
        data.set('history[' + index + '][role]', entry.role);
        data.set('history[' + index + '][content]', entry.content);
    });
    const abort = new AbortController();
    requests.set(form, abort);
    const timer = setTimeout(() => abort.abort(), 30000);
    const onNavigate = () => abort.abort();
    document.addEventListener('livewire:navigating', onNavigate, { once: true });
    form.dataset.busy = 'true';
    let responseElement;
    try {
        setBusy(section, true);
        responseElement = appendQuestion(section, question);
        pendingTurns.set(form, { response: responseElement, question });
        showAnswer(section, responseElement, { text: 'Sedang membaca laporan. Mohon tunggu...', evidence: [] });
        status.textContent = 'Sedang menganalisis…';
        const response = await fetch(form.action, {
            method: 'POST', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: data, signal: abort.signal,
        });
        const payload = await response.json().catch(() => ({}));
        if (!response.ok) {
            const validation = payload.errors ? Object.values(payload.errors).flat()[0] : null;
            throw new Error(response.status === 429 ? 'Terlalu banyak permintaan. Coba sebentar lagi.' : response.status === 419 ? 'Sesi berakhir. Muat ulang halaman.' : (validation || payload.message || 'Jawaban belum tersedia. Coba lagi.'));
        }
        if (typeof payload.text !== 'string' || !Array.isArray(payload.evidence)
            || !payload.evidence.every(fact => typeof fact.label === 'string' && typeof fact.value === 'string' && typeof fact.comparison === 'string')) {
            throw new Error('Jawaban belum valid. Coba lagi.');
        }
        if (!section.isConnected || requests.get(form) !== abort) return;
        showAnswer(section, responseElement, payload);
        if (payload.supported !== false) {
            histories.set(form, [...history, { role: 'user', content: question }, { role: 'assistant', content: payload.text }].slice(-4));
        }
        status.textContent = payload.supported === false ? 'Balasan panduan tersedia.' : 'Jawaban siap.';
    } catch (error) {
        if (section.isConnected && requests.get(form) === abort) {
            const message = error.name === 'AbortError' ? 'Jawaban belum diterima karena waktu tunggu habis atau permintaan terhenti. Silakan kirim ulang.'
                : error instanceof TypeError ? 'Koneksi terganggu. Jawaban belum diterima. Periksa koneksi lalu kirim ulang.' : error.message;
            responseElement ??= appendQuestion(section, question);
            showAnswer(section, responseElement, { text: message, evidence: [], retry: question });
            status.textContent = 'Belum berhasil dijawab. Gunakan Kirim ulang atau tulis pertanyaan lain.';
        }
    } finally {
        clearTimeout(timer);
        document.removeEventListener('livewire:navigating', onNavigate);
        if (requests.get(form) === abort) {
            requests.delete(form);
            pendingTurns.delete(form);
            delete form.dataset.busy;
            setBusy(section, false);
        }
    }
});

initializeSales();
document.addEventListener('livewire:navigated', initializeSales);

new MutationObserver(() => {
    for (const [canvas, chart] of charts) {
        const [color, muted] = chartColors(canvas);
        [color, muted].forEach((value, index) => {
            chart.data.datasets[index].borderColor = value;
            chart.data.datasets[index].backgroundColor = value;
        });
        chart.options.scales.x.ticks.color = muted;
        chart.options.scales.y.ticks.color = muted;
        chart.options.plugins.legend.labels.color = muted;
        chart.update('none');
    }
}).observe(document.documentElement, { attributes: true, attributeFilter: ['class'] });
