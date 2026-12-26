import { initChrome } from './chrome.js';
import { initUploads } from './uploads.js';
import { initColors } from './colors.js';
import { initConfirms } from './confirm.js';
import { initModals } from './modal.js';
import { initSlugs } from './slug.js';

document.addEventListener('DOMContentLoaded', () => {
    initChrome();
    initUploads();
    initColors();
    initConfirms();
    initModals();
    initSlugs();

    // Chart.js is a separate chunk, fetched only on the page that draws charts.
    const charts = document.querySelector('[data-dashboard-charts]');
    if (charts) import('./charts.js').then(({ initCharts }) => initCharts(charts));
});

// Back/forward cache: never show a restored admin page after logout — re-fetch it from the server.
window.addEventListener('pageshow', (event) => {
    if (event.persisted) window.location.reload();
});
