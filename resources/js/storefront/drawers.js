// Side menu, cart and wishlist drawers.
// Markup contract:
//   trigger  : <button data-drawer-open="menu-drawer">
//   drawer   : <div id="menu-drawer" class="drawer" data-drawer>
//   closers  : any element inside with data-overlay-close (backdrop + close buttons), incl. ones injected later
import { openOverlay, closeOverlay } from './overlay';

export function initDrawers() {
    document.querySelectorAll('[data-drawer-open]').forEach((trigger) => {
        trigger.addEventListener('click', () => {
            openOverlay(document.getElementById(trigger.dataset.drawerOpen));
        });
    });

    // Delegated, so closers injected later (cart/wishlist bodies re-rendered via fetch) work too.
    document.addEventListener('click', (event) => {
        const closer = event.target.closest?.('[data-overlay-close]');
        const drawer = closer?.closest('[data-drawer]');
        if (drawer) closeOverlay(drawer);
    });

    document.querySelectorAll('[data-drawer]').forEach((drawer) => {
        // Navigating inside the drawer (menu links) closes it.
        drawer.querySelectorAll('[data-drawer-link]').forEach((link) => {
            link.addEventListener('click', () => closeOverlay(drawer));
        });
    });
}

// Menu tree: the chevron folds / unfolds a branch (the name itself is a normal link to the category page).
export function initMenuTree() {
    document.addEventListener('click', (event) => {
        const toggle = event.target.closest?.('[data-tree-toggle]');
        if (!toggle) return;

        const panel = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!panel) return;

        const open = toggle.getAttribute('aria-expanded') === 'true';
        toggle.setAttribute('aria-expanded', open ? 'false' : 'true');
        panel.hidden = open;
    });
}
