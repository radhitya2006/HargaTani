import { CategoryScale, Chart, Filler, LineController, LineElement, LinearScale, PointElement, Tooltip } from 'chart.js';

Chart.register(CategoryScale, Filler, LineController, LineElement, LinearScale, PointElement, Tooltip);

function chartColors(canvas) {
    const styles = getComputedStyle(canvas);

    return {
        line: styles.getPropertyValue('--color-primary').trim() || '#163e32',
        fill: styles.getPropertyValue('--market-chart-fill').trim() || 'rgba(22, 62, 50, 0.12)',
        ticks: styles.getPropertyValue('--muted').trim() || '#5e6a61',
        grid: styles.getPropertyValue('--color-line').trim() || '#d9ded2',
    };
}

export function renderFieldNdviChart(canvas) {
    if (canvas.dataset.chartRendered === 'true') return;
    canvas.dataset.chartRendered = 'true';

    const points = JSON.parse(canvas.dataset.fieldNdviChart || '[]');
    if (!points.length) return;

    const colors = chartColors(canvas);

    const chart = new Chart(canvas, {
        type: 'line',
        data: {
            labels: points.map((p) => p.date),
            datasets: [{
                label: 'NDVI',
                data: points.map((p) => p.ndvi),
                borderColor: colors.line,
                backgroundColor: colors.fill,
                borderWidth: 2.5,
                fill: 'start',
                tension: 0.2,
                pointRadius: 4,
                pointHoverRadius: 6,
                pointBackgroundColor: colors.line,
            }],
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            animation: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                x: {
                    grid: { display: false },
                    ticks: { color: colors.ticks, maxRotation: 0, maxTicksLimit: 8 },
                },
                y: {
                    min: -0.2,
                    max: 1.0,
                    grid: { color: colors.grid },
                    ticks: { color: colors.ticks, stepSize: 0.2 },
                },
            },
            plugins: {
                tooltip: {
                    callbacks: {
                        label: ({ dataIndex }) => {
                            const item = points[dataIndex];
                            const lines = [
                                `NDVI: ${item.ndvi.toFixed(4)}`,
                                `B08 (NIR): ${item.b08} · B04 (Red): ${item.b04}`,
                            ];
                            if (item.delta !== null) {
                                const sign = item.delta > 0 ? '+' : '';
                                lines.push(`Perubahan: ${sign}${item.delta.toFixed(4)}`);
                            }
                            if (item.cloud !== null) {
                                lines.push(`Tutupan awan: ${item.cloud}%`);
                            }
                            return lines;
                        },
                    },
                },
            },
        },
    });

    new MutationObserver((_, observer) => {
        if (!canvas.isConnected) {
            observer.disconnect();
            return;
        }
        const updated = chartColors(canvas);
        const [dataset] = chart.data.datasets;
        dataset.borderColor = updated.line;
        dataset.pointBackgroundColor = updated.line;
        dataset.backgroundColor = updated.fill;
        chart.options.scales.x.ticks.color = updated.ticks;
        chart.options.scales.y.ticks.color = updated.ticks;
        chart.options.scales.y.grid.color = updated.grid;
        chart.update('none');
    }).observe(document.documentElement, { attributeFilter: ['class'] });
}
