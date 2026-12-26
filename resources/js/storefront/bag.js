// Server-backed bag + wishlist UI: add to bag, wishlist hearts, drawer rendering, live badge counts.
// The server owns prices, stock and totals; this module only says WHICH variant and HOW MANY.
import { request, ApiError } from './cart-api';
import { openOverlay } from './overlay';
import { selectedColor, stockFor } from './product-colors';
import { showToast } from './toast';

const $ = (selector, root = document) => root.querySelector(selector);
const $$ = (selector, root = document) => [...root.querySelectorAll(selector)];

function setCounts(data) {
    if (typeof data.cart_count === 'number') {
        $$('[data-cart-count]').forEach((el) => (el.textContent = `(${data.cart_count})`));
    }
    if (typeof data.wishlist_count === 'number') {
        $$('[data-wishlist-count]').forEach((el) => (el.textContent = `(${data.wishlist_count})`));
    }
}

function renderCart(data) {
    const body = $('#cart-body');
    if (body && data.html) body.innerHTML = data.html;
    setCounts(data);
}

function renderWishlist(data) {
    const body = $('#wishlist-body');
    if (body && data.html) body.innerHTML = data.html;
    setCounts(data);
}

async function refreshCart() {
    const drawer = $('#cart-drawer');
    if (!drawer) return;
    try {
        renderCart(await request('GET', drawer.dataset.cartUrl));
    } catch (error) {
        /* toast already shown */
    }
}

async function refreshWishlist() {
    const drawer = $('#wishlist-drawer');
    if (!drawer) return;
    try {
        renderWishlist(await request('GET', drawer.dataset.wishlistUrl));
    } catch (error) {
        /* toast already shown */
    }
}

/** Run an async action on a button with an aria-busy guard against double clicks. */
async function busy(button, action) {
    if (button.getAttribute('aria-busy') === 'true') return;
    button.setAttribute('aria-busy', 'true');
    try {
        await action();
    } catch (error) {
        if (!(error instanceof ApiError)) throw error;
    } finally {
        button.removeAttribute('aria-busy');
    }
}

function selectedVariant() {
    const page = $('[data-product-page]');
    const chosen = page && $('[data-variant][aria-pressed="true"]', page);
    return page && chosen ? { page, chosen } : null;
}

/** Product page: the error also stays readable under the buttons after the toast has gone. */
function setProductError(message = '') {
    const line = $('#product-error');
    if (!line) return;
    line.textContent = message;
    line.classList.toggle('hidden', message === '');
}

async function addToCart(button) {
    let payload;
    const onProductPage = !button.dataset.productId;
    if (onProductPage) setProductError();

    if (button.dataset.productId) {
        payload = { product_id: Number(button.dataset.productId), stitch_type: button.dataset.stitch, size: button.dataset.size, quantity: 1 };
    } else {
        const picked = selectedVariant();
        if (!picked || stockFor(picked.chosen, selectedColor(picked.page)) < 1) {
            const message = picked ? 'Sorry, this size is sold out.' : 'Please select a size first.';
            setProductError(message);
            showToast(message, 4200, { error: true });
            return;
        }
        payload = {
            product_id: Number(picked.page.dataset.productId),
            stitch_type: picked.chosen.dataset.stitch,
            size: picked.chosen.dataset.size,
            quantity: Number($('#detail-qty')?.textContent || 1),
        };
        const color = $('[data-color-input]', picked.page);
        if (color) payload.product_color_id = Number(color.value);
    }

    const buyNow = button.hasAttribute('data-buy-now');
    let data;
    try {
        data = await request('POST', '/cart/items', payload);
    } catch (error) {
        if (onProductPage && error instanceof ApiError) setProductError(error.message);
        throw error;
    }
    renderCart(data);

    if (buyNow) {
        window.location.href = $('[data-product-page]')?.dataset.checkoutUrl || '/checkout';
        return;
    }

    // The opening bag drawer is the confirmation (a toast would sit on top of its checkout button).
    openOverlay($('#cart-drawer'));
}

async function toggleWishlist(button) {
    const productId = Number(button.dataset.productId);
    const payload = { product_id: productId };
    const picked = button.closest('[data-product-page]') ? selectedVariant() : null;

    if (picked) {
        payload.stitch_type = picked.chosen.dataset.stitch;
        payload.size = picked.chosen.dataset.size;
    }

    const data = await request('POST', '/wishlist/toggle', payload);
    setCounts(data);
    showToast(data.message);

    if (picked) {
        picked.chosen.dataset.wishlisted = data.saved ? '1' : '0';
        button.setAttribute('aria-pressed', String(Boolean(data.saved)));
    }

    // Card hearts reflect "this product is saved in any variant".
    $$('[data-wishlist-toggle]').forEach((heart) => {
        if (heart.closest('[data-product-page]')) return;
        heart.setAttribute('aria-pressed', String(data.product_ids.includes(Number(heart.dataset.productId))));
    });

    const drawer = $('#wishlist-drawer');
    if (drawer && data.html) renderWishlist(data);
}

async function afterCartChange(data) {
    if ($('[data-checkout-page]')) {
        window.location.reload();
        return;
    }
    renderCart(data);
}

export function initBag() {
    document.addEventListener('click', (event) => {
        const target = event.target;
        if (!(target instanceof Element)) return;

        const add = target.closest('[data-add-to-cart]');
        if (add && !add.disabled) {
            event.preventDefault();
            busy(add, () => addToCart(add));
            return;
        }

        const heart = target.closest('[data-wishlist-toggle]');
        if (heart) {
            event.preventDefault();
            busy(heart, () => toggleWishlist(heart));
            return;
        }

        const qty = target.closest('[data-cart-qty]');
        if (qty && !qty.disabled) {
            busy(qty, async () => afterCartChange(await request('PATCH', `/cart/items/${qty.dataset.cartQty}`, { quantity: Number(qty.dataset.qty) })));
            return;
        }

        const remove = target.closest('[data-cart-remove]');
        if (remove) {
            busy(remove, async () => afterCartChange(await request('DELETE', `/cart/items/${remove.dataset.cartRemove}`)));
            return;
        }

        const wishRemove = target.closest('[data-wishlist-remove]');
        if (wishRemove) {
            busy(wishRemove, async () => {
                const data = await request('DELETE', `/wishlist/items/${wishRemove.dataset.wishlistRemove}`);
                renderWishlist(data);
                $$('[data-wishlist-toggle]').forEach((heart) => {
                    if (!heart.closest('[data-product-page]')) heart.setAttribute('aria-pressed', String(data.product_ids.includes(Number(heart.dataset.productId))));
                });
            });
            return;
        }

        const move = target.closest('[data-wishlist-move]');
        if (move) {
            busy(move, async () => {
                const data = await request('POST', `/wishlist/items/${move.dataset.wishlistMove}/move`);
                renderWishlist(data);
                showToast(data.message);
                await refreshCart();
            });
            return;
        }

        // Fresh contents every time a drawer opens.
        if (target.closest('[data-drawer-open="cart-drawer"]')) refreshCart();
        if (target.closest('[data-drawer-open="wishlist-drawer"]')) refreshWishlist();
    });
}
