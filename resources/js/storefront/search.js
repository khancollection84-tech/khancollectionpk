// Search overlay: debounced live search against store.search. Results are built with
// createElement/textContent only — server text is never interpolated into innerHTML.
import { openOverlay, closeOverlay } from './overlay';

const DEBOUNCE_MS = 250;
const MIN_CHARS = 2;

function card(item) {
    const link = document.createElement('a');
    link.href = item.url;
    link.className = 'group block';

    const frame = document.createElement('div');
    frame.className = 'aspect-[3/4] bg-brand-beige overflow-hidden';
    if (item.image) {
        const img = document.createElement('img');
        img.src = item.image;
        img.alt = item.title;
        img.loading = 'lazy';
        img.decoding = 'async';
        img.className = 'w-full h-full object-cover transition duration-500 group-hover:scale-105';
        frame.appendChild(img);
    }

    const title = document.createElement('p');
    title.className = 'mt-2 text-xs sm:text-sm font-light leading-snug line-clamp-2';
    title.textContent = item.title;

    const price = document.createElement('p');
    price.className = 'mt-1 text-xs font-medium tracking-wide';
    price.textContent = `${item.currency} ${item.price}`;

    link.append(frame, title, price);
    return link;
}

export function initSearch() {
    const overlay = document.getElementById('search-overlay');
    if (!overlay) return;

    const input = overlay.querySelector('#search-input');
    const results = overlay.querySelector('#search-results');
    const status = overlay.querySelector('#search-status');
    const url = overlay.dataset.searchUrl;
    let timer = null;
    let controller = null;

    const clear = (message = '', error = false) => {
        results.replaceChildren();
        status.textContent = message;
        status.classList.toggle('is-error-text', error);
    };

    const run = async (term) => {
        controller?.abort();
        controller = new AbortController();
        status.textContent = 'Searching…';
        status.classList.remove('is-error-text');
        try {
            const response = await fetch(`${url}?q=${encodeURIComponent(term)}`, {
                headers: { Accept: 'application/json' },
                signal: controller.signal,
            });
            if (!response.ok) throw new Error(String(response.status));
            const { results: items } = await response.json();
            results.replaceChildren(...items.map(card));
            status.textContent = items.length ? '' : 'No products found';
        } catch (error) {
            if (error.name === 'AbortError') return; // a newer query superseded this one
            clear('Search is unavailable right now', true);
        }
    };

    input?.addEventListener('input', () => {
        clearTimeout(timer);
        const term = input.value.trim();
        if (term.length < MIN_CHARS) {
            controller?.abort();
            clear();
            return;
        }
        timer = setTimeout(() => run(term), DEBOUNCE_MS);
    });

    // Enter with nothing useful typed does nothing; never submits a page.
    input?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter') event.preventDefault();
    });

    document.querySelectorAll('[data-search-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => openOverlay(overlay, { focusSelector: '#search-input' }));
    });

    overlay.querySelectorAll('[data-overlay-close]').forEach((closer) => {
        closer.addEventListener('click', () => closeOverlay(overlay));
    });
}
