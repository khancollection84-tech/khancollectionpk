// Product detail page: gallery + lightbox, stitch type / size / stock, quantity, wishlist heart state, sticky bar.
import { openOverlay, closeOverlay } from './overlay';
import { initColors, selectedColor, stockFor } from './product-colors';

const fmt = (value) => Number(value).toLocaleString('en-US');

function initGallery(root) {
    const main = document.getElementById('main-product-img');
    const thumbs = [...root.querySelectorAll('[data-gallery-thumb]')];
    const lightbox = document.getElementById('lightbox');
    const lightboxImg = document.getElementById('lightbox-img');

    const show = (src, alt) => {
        main.style.opacity = '0.35';
        setTimeout(() => {
            main.src = src;
            main.alt = alt || main.alt;
            main.style.opacity = '1';
        }, 140);
        thumbs.forEach((other) => {
            const active = other.dataset.src === src;
            other.classList.toggle('border-brand-black', active);
            other.classList.toggle('opacity-100', active);
            other.classList.toggle('border-transparent', !active);
            other.classList.toggle('opacity-60', !active);
        });
    };
    thumbs.forEach((thumb) => thumb.addEventListener('click', () => show(thumb.dataset.src, thumb.dataset.alt)));

    const frame = root.querySelector('[data-lightbox-open]');
    if (frame && lightbox) {
        const open = () => {
            lightboxImg.src = main.src;
            lightboxImg.alt = main.alt;
            openOverlay(lightbox);
        };
        frame.addEventListener('click', open);
        frame.addEventListener('keydown', (event) => {
            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                open();
            }
        });
        lightbox.addEventListener('click', () => closeOverlay(lightbox));
        // Drop the image once closed so nothing stays loaded/focusable.
        new MutationObserver(() => {
            if (!lightbox.classList.contains('is-open')) lightboxImg.removeAttribute('src');
        }).observe(lightbox, { attributes: true, attributeFilter: ['class'] });
    }

    return show;
}

/** Returns a function that re-reads the sizes after the color changed. */
function initVariants(root) {
    const buttons = [...root.querySelectorAll('[data-variant]')];
    if (buttons.length === 0) return () => {};

    const stitchButtons = [...root.querySelectorAll('[data-stitch-option]')];
    const sizeLabel = document.getElementById('selected-size-label');
    const stockNote = document.getElementById('stock-note');
    const priceEls = [document.getElementById('product-price'), document.getElementById('sticky-bar-price')].filter(Boolean);
    const lowStock = Number(root.dataset.lowStock || 5);
    const basePrice = Number(root.dataset.basePrice || 0);
    const currency = root.dataset.currency || 'PKR';

    const select = (button) => {
        buttons.forEach((other) => other.setAttribute('aria-pressed', String(other === button)));
        if (sizeLabel) sizeLabel.textContent = button.dataset.size;
        document.getElementById('product-error')?.classList.add('hidden');   // it was about the previous choice

        const heart = root.querySelector('[data-wishlist-toggle]');
        if (heart) heart.setAttribute('aria-pressed', String(button.dataset.wishlisted === '1'));

        const color = selectedColor(root);
        const stock = stockFor(button, color);
        if (stockNote) {
            stockNote.textContent = color?.dataset.out === '1' ? '' : stock < 1 ? 'Sold out' : stock <= lowStock ? `Only ${stock} left` : 'In stock';
            stockNote.classList.toggle('is-error-text', stock < 1);
            stockNote.classList.toggle('text-brand-crimson', stock >= 1 && stock <= lowStock);
        }
        priceEls.forEach((el) => (el.textContent = `${currency} ${fmt(basePrice + Number(button.dataset.priceDelta || 0))}`));
    };

    const showType = (type) => {
        stitchButtons.forEach((option) => option.setAttribute('aria-pressed', String(option.dataset.stitchOption === type)));
        let first = null;
        buttons.forEach((button) => {
            const match = button.dataset.stitch === type;
            button.classList.toggle('hidden', !match);
            if (match && !first && stockFor(button, selectedColor(root)) > 0) first = button;
        });
        select(first || buttons.find((button) => button.dataset.stitch === type));
    };

    buttons.forEach((button) => button.addEventListener('click', () => select(button)));
    stitchButtons.forEach((option) => option.addEventListener('click', () => showType(option.dataset.stitchOption)));

    const current = () => buttons.find((button) => button.getAttribute('aria-pressed') === 'true') || buttons[0];
    select(current());

    return () => {
        const color = selectedColor(root);
        // A color with its own stock sells in every size; otherwise each size keeps its own limit.
        buttons.forEach((button) => (button.disabled = !color?.dataset.stock && Number(button.dataset.stock) < 1));
        const chosen = current();
        select(chosen.disabled ? buttons.find((button) => !button.disabled && button.dataset.stitch === chosen.dataset.stitch) || chosen : chosen);
    };
}

function initQuantity(root) {
    const qty = document.getElementById('detail-qty');
    if (!qty) return;
    root.querySelectorAll('[data-qty-step]').forEach((button) => {
        button.addEventListener('click', () => {
            const next = Number(qty.textContent) + Number(button.dataset.qtyStep);
            qty.textContent = String(Math.min(10, Math.max(1, next)));
        });
    });
}

function initStickyBar() {
    const bar = document.getElementById('mobile-sticky-bar');
    const cta = document.getElementById('primary-cta-block');
    if (!bar || !cta) return;

    // Scroll handler (not IntersectionObserver) so it stays reliable when rendering is throttled.
    const update = () => {
        const pastCta = cta.getBoundingClientRect().bottom < 0;
        bar.classList.toggle('translate-y-full', !pastCta);
    };

    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('resize', update, { passive: true });
    update();
}

export function initProductPage() {
    const root = document.querySelector('[data-product-page]');
    if (!root) return;

    const showPhoto = initGallery(root);
    const refreshSizes = initVariants(root);
    initColors(root, { showPhoto, refreshSizes });
    initQuantity(root);
    initStickyBar();
}
