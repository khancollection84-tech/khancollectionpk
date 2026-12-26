// Dashboard charts: Orders (stacked bars) and Sales (area line). Loaded on demand by admin.js, only when the dashboard is open.
// All three ranges come with the page (data-trends), so the toggle never waits for the server.
import { BarController, BarElement, CategoryScale, Chart, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip } from 'chart.js';

Chart.register(BarController, BarElement, CategoryScale, Filler, LinearScale, LineController, LineElement, PointElement, Tooltip);

const INK = '#0a0a0a';
const CANCELLED = '#a3a3a3';
const MUTE = '#737373';
const GRID = '#f0f0f0';
const DELIVERED_ONLY = 'Delivered orders only';

const count = (n) => Number(n).toLocaleString('en-US');
const pkr = (n) => `PKR ${count(n)}`;
const short = (n) => {
    if (n >= 1_000_000) return `${Number((n / 1_000_000).toFixed(1))}M`;
    if (n >= 1_000) return `${Number((n / 1_000).toFixed(1))}k`;
    return String(n);
};
const sum = (list) => list.reduce((total, n) => total + n, 0);

function baseOptions(reduceMotion) {
    return {
        responsive: true,
        maintainAspectRatio: false,
        animation: reduceMotion ? false : { duration: 500, easing: 'easeOutCubic' },
        interaction: { mode: 'index', intersect: false },
        plugins: {
            tooltip: {
                backgroundColor: INK,
                cornerRadius: 0,
                padding: 10,
                boxPadding: 4,
                titleFont: { family: 'Inter, sans-serif', size: 11, weight: 500 },
                bodyFont: { family: 'Inter, sans-serif', size: 12 },
            },
        },
        scales: {
            x: {
                grid: { display: false },
                border: { color: '#d4d4d4' },
                ticks: { color: MUTE, font: { family: 'Inter, sans-serif', size: 10 }, maxRotation: 0, autoSkip: true, autoSkipPadding: 14 },
            },
            y: {
                beginAtZero: true,
                grid: { color: GRID },
                border: { display: false },
                ticks: { color: MUTE, font: { family: 'Inter, sans-serif', size: 10 }, maxTicksLimit: 5, padding: 6 },
            },
        },
    };
}

function ordersChart(canvas, reduceMotion) {
    const options = baseOptions(reduceMotion);
    options.scales.x.stacked = true;
    options.scales.y.stacked = true;
    options.scales.y.ticks.precision = 0;
    options.plugins.tooltip.callbacks = {
        label: (item) => ` ${item.dataset.label}: ${count(item.raw)}`,
        footer: (items) => `Total: ${count(sum(items.map((item) => item.raw)))}`,
    };

    // A white top edge keeps the two stacked parts visibly separate without relying on their shade alone.
    const bar = { maxBarThickness: 22, categoryPercentage: 0.8, barPercentage: 0.9, borderColor: '#fff', borderWidth: { top: 1 }, borderSkipped: false };

    return new Chart(canvas, {
        type: 'bar',
        data: {
            labels: [],
            datasets: [
                { label: 'Active', data: [], backgroundColor: INK, ...bar },
                { label: 'Cancelled', data: [], backgroundColor: CANCELLED, ...bar },
            ],
        },
        options,
    });
}

function salesChart(canvas, reduceMotion) {
    const options = baseOptions(reduceMotion);
    options.scales.y.ticks.precision = 0;
    options.scales.y.ticks.callback = short;
    options.plugins.tooltip.displayColors = false;
    options.plugins.tooltip.footerFont = { family: 'Inter, sans-serif', size: 10, weight: 400 };
    options.plugins.tooltip.callbacks = { label: (item) => pkr(item.raw), footer: () => DELIVERED_ONLY };

    return new Chart(canvas, {
        type: 'line',
        data: {
            labels: [],
            datasets: [{
                label: 'Sales (PKR)',
                data: [],
                borderColor: INK,
                borderWidth: 2,
                backgroundColor: 'rgb(10 10 10 / 0.07)',
                fill: true,
                cubicInterpolationMode: 'monotone', // smooth, but never dips below the real values
                pointRadius: 0,
                pointHoverRadius: 4,
                pointHitRadius: 16,
                pointBackgroundColor: INK,
                pointHoverBorderColor: '#fff',
                pointHoverBorderWidth: 2,
            }],
        },
        options,
    });
}

export function initCharts(root) {
    const trends = JSON.parse(root.dataset.trends);
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const panels = {
        orders: { el: root.querySelector('[data-chart="orders"]'), make: ordersChart, chart: null },
        sales: { el: root.querySelector('[data-chart="sales"]'), make: salesChart, chart: null },
    };
    const buttons = [...root.querySelectorAll('[data-range]')];

    const show = (range) => {
        const { labels, titles, active, cancelled, revenue, caption } = trends[range];
        const content = {
            orders: { series: [active, cancelled], figure: count(sum(active)), note: `plus ${count(sum(cancelled))} cancelled`, empty: sum(active) + sum(cancelled) === 0 },
            sales: { series: [revenue], figure: pkr(sum(revenue)), note: DELIVERED_ONLY, empty: sum(revenue) === 0 },
        };

        Object.entries(panels).forEach(([key, panel]) => {
            const { series, figure, note, empty } = content[key];
            const canvas = panel.el.querySelector('canvas');

            panel.el.querySelector('[data-figure]').textContent = figure;
            panel.el.querySelector('[data-note]').textContent = `${note} · ${caption}`;
            panel.el.querySelector('[data-empty]').hidden = !empty;
            panel.el.querySelector('[data-plot]').hidden = empty;
            canvas.setAttribute('aria-label', `${key === 'orders' ? 'Orders' : 'Sales'}, ${caption}: ${figure}, ${note}`);
            if (empty) return;

            panel.chart ??= panel.make(canvas, reduceMotion);
            panel.chart.data.labels = labels;
            series.forEach((values, i) => (panel.chart.data.datasets[i].data = values));
            panel.chart.options.plugins.tooltip.callbacks.title = (items) => titles[items[0].dataIndex];
            panel.chart.update();
        });

        buttons.forEach((button) => {
            const current = button.dataset.range === range;
            button.classList.toggle('is-active', current);
            button.setAttribute('aria-pressed', String(current));
        });
    };

    buttons.forEach((button) => button.addEventListener('click', () => show(button.dataset.range)));
    show(root.dataset.default);
}
