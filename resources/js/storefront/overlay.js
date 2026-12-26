// Shared open/close behaviour for drawers and the search overlay:
// `.is-open` class, aria-hidden, body scroll lock, focus restore, Escape to close.

const openStack = [];
let lockCount = 0;

// The class goes on <html> AND <body>: html carries overflow-x:hidden, so it owns the
// viewport scroll and body alone cannot lock the page.
function lockScroll() {
    lockCount += 1;
    document.documentElement.classList.add('is-scroll-locked');
    document.body.classList.add('is-scroll-locked');
}

function unlockScroll() {
    lockCount = Math.max(0, lockCount - 1);
    if (lockCount === 0) {
        document.documentElement.classList.remove('is-scroll-locked');
        document.body.classList.remove('is-scroll-locked');
    }
}

export function isOpen(el) {
    return el.classList.contains('is-open');
}

export function openOverlay(el, { focusSelector } = {}) {
    if (!el || isOpen(el)) return;

    // Only one overlay at a time.
    [...openStack].forEach((entry) => closeOverlay(entry.el));

    const returnFocus = document.activeElement;
    el.classList.add('is-open');
    el.setAttribute('aria-hidden', 'false');
    lockScroll();
    openStack.push({ el, returnFocus });

    const target = (focusSelector && el.querySelector(focusSelector)) || el.querySelector('button[data-overlay-close]');
    // `.is-open` makes the panel visible immediately (visibility delay only applies on close).
    if (target) target.focus({ preventScroll: true });
}

export function closeOverlay(el) {
    if (!el || !isOpen(el)) return;

    el.classList.remove('is-open');
    el.setAttribute('aria-hidden', 'true');
    unlockScroll();

    const index = openStack.findIndex((entry) => entry.el === el);
    if (index !== -1) {
        const [{ returnFocus }] = openStack.splice(index, 1);
        if (returnFocus && typeof returnFocus.focus === 'function') {
            returnFocus.focus({ preventScroll: true });
        }
    }
}

document.addEventListener('keydown', (event) => {
    if (event.key !== 'Escape' || openStack.length === 0) return;
    closeOverlay(openStack[openStack.length - 1].el);
});
