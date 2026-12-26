// Home "New Arrivals" tabs: shows/hides the server-rendered cards by their data-groups tokens.
export function initArrivalTabs() {
    const section = document.querySelector('[data-arrivals]');
    if (!section) return;

    const tabs = [...section.querySelectorAll('[data-arrivals-tab]')];
    const cards = [...section.querySelectorAll('[data-arrivals-grid] > [data-groups]')];
    const empty = section.querySelector('[data-arrivals-empty]');

    tabs.forEach((tab) => {
        tab.addEventListener('click', () => {
            const key = tab.dataset.arrivalsTab;
            tabs.forEach((other) => other.setAttribute('aria-selected', String(other === tab)));

            let visible = 0;
            cards.forEach((card) => {
                const show = key === 'all' || card.dataset.groups.split(' ').includes(key);
                card.classList.toggle('hidden', !show);
                if (show) visible += 1;
            });
            empty?.classList.toggle('hidden', visible > 0);
        });
    });
}
