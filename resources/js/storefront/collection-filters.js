// Collection page: auto-submit sort, tidy the GET query, and the 2/3/4 column density switcher.
const GRID_CLASSES = { 2: 'lg:grid-cols-2', 3: 'lg:grid-cols-3', 4: 'lg:grid-cols-4' };

export function initCollectionFilters() {
    const form = document.querySelector('[data-filter-form]');
    if (form) {
        // "All" radios submit an empty value: drop empties (and paging) so URLs stay clean.
        form.addEventListener('submit', () => {
            form.querySelectorAll('input[type="radio"]').forEach((input) => {
                if (input.value === '') input.disabled = true;
            });
        });

        document.querySelectorAll('[data-auto-submit]').forEach((control) => {
            control.addEventListener('change', () => form.requestSubmit());
        });
    }

    const grid = document.getElementById('product-grid');
    const buttons = [...document.querySelectorAll('[data-grid-cols]')];
    if (!grid || buttons.length === 0) return;

    buttons.forEach((button) => {
        button.addEventListener('click', () => {
            const cols = Number(button.dataset.gridCols);
            Object.values(GRID_CLASSES).forEach((cls) => grid.classList.remove(cls));
            grid.classList.add(GRID_CLASSES[cols] || GRID_CLASSES[4]);
            buttons.forEach((other) => {
                const active = other === button;
                other.classList.toggle('text-brand-black', active);
                other.setAttribute('aria-pressed', String(active));
            });
        });
    });
}
