// Color swatches on the product page. Only rendered (and only active) when the product has colors.
const COLLAPSED = 12;

export const selectedColor = (root) => root.querySelector('[data-color][aria-pressed="true"]');

/** Units left for a size: a color with its own stock counts for itself, otherwise the size's stock does. */
export const stockFor = (size, color) => Number(color?.dataset.stock || size.dataset.stock);

export function initColors(root, { showPhoto, refreshSizes }) {
    const swatches = [...root.querySelectorAll('[data-color]')];
    if (swatches.length === 0) return;

    const label = root.querySelector('[data-color-label]');
    const input = root.querySelector('[data-color-input]');
    const canBuy = input.closest('[data-can-buy]').dataset.canBuy === '1'; // off for sold-out products and admins
    const soldOut = root.querySelector('[data-color-out]');
    const toggle = root.querySelector('[data-colors-toggle]');
    const buyButtons = document.querySelectorAll('[data-add-to-cart]:not([data-product-id])');
    let expanded = false;

    // Collapsed: the first 12, plus the chosen one if it sits further down.
    const layout = () => swatches.forEach((swatch, i) => {
        swatch.classList.toggle('hidden', !expanded && i >= COLLAPSED && swatch.getAttribute('aria-pressed') !== 'true');
    });

    const select = (swatch) => {
        swatches.forEach((other) => other.setAttribute('aria-pressed', String(other === swatch)));
        label.textContent = swatch.dataset.name;
        input.value = swatch.dataset.color;

        const out = swatch.dataset.out === '1';
        soldOut.classList.toggle('hidden', !out);
        buyButtons.forEach((button) => (button.disabled = out || !canBuy));
        refreshSizes();
        layout();
    };

    swatches.forEach((swatch) => swatch.addEventListener('click', () => {
        select(swatch);
        if (swatch.dataset.photo) showPhoto(swatch.dataset.photo, swatch.dataset.name);
    }));

    toggle?.addEventListener('click', () => {
        expanded = !expanded;
        toggle.textContent = expanded ? 'See Fewer Colors' : 'See All Colors';
        toggle.setAttribute('aria-expanded', String(expanded));
        layout();
    });

    select(selectedColor(root) || swatches[0]);
}
