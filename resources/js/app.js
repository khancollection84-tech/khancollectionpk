import { initHeader } from './storefront/header';
import { initDrawers, initMenuTree } from './storefront/drawers';
import { initSearch } from './storefront/search';
import { initScrollReveal } from './storefront/scroll-reveal';
import { initBag } from './storefront/bag';
import { initHeroSlider } from './storefront/hero-slider';
import { initArrivalTabs } from './storefront/arrival-tabs';
import { initCollectionFilters } from './storefront/collection-filters';
import { initProductPage } from './storefront/product-page';
import { initAccordions } from './storefront/accordion';
import { initAuthTabs } from './storefront/auth-tabs';
import { initCheckout } from './storefront/checkout';
import './storefront/toast';

document.addEventListener('DOMContentLoaded', () => {
    initHeader();
    initDrawers();
    initMenuTree();
    initSearch();
    initScrollReveal();
    initBag();
    initHeroSlider();
    initArrivalTabs();
    initCollectionFilters();
    initProductPage();
    initAccordions();
    initAuthTabs();
    initCheckout();
});

// Account, checkout and order pages must not be restored from the back/forward cache (e.g. after logout).
window.addEventListener('pageshow', (event) => {
    if (event.persisted && /^\/(account|checkout|order\/)/.test(window.location.pathname)) {
        window.location.reload();
    }
});
