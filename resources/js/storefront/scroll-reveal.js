// Scroll-triggered reveals: footer wordmark + `.reveal-up` / `.reveal-card` blocks.
export function initScrollReveal() {
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const supportsObserver = 'IntersectionObserver' in window;

    const footerText = document.getElementById('footer-brand-text');
    const footerTrigger = document.getElementById('footer-brand-trigger');
    if (footerText && footerTrigger) {
        if (!supportsObserver || reduceMotion) {
            footerText.classList.add('is-visible');
        } else {
            const footerObserver = new IntersectionObserver(
                (entries) => {
                    if (entries.some((entry) => entry.isIntersecting)) {
                        footerText.classList.add('is-visible');
                        footerObserver.disconnect();
                    }
                },
                { threshold: 0.15 },
            );
            footerObserver.observe(footerTrigger);
        }
    }

    const items = document.querySelectorAll('.reveal-up, .reveal-card');
    if (!supportsObserver || reduceMotion) {
        items.forEach((item) => item.classList.add('in-view'));
        return;
    }

    const STAGGER_MS = 70;
    const MAX_STEPS = 5; // later cards in a row never wait longer than ~350ms

    const reveal = (batch) => {
        batch.forEach((item, step) => {
            // Items that already carry an inline delay (product cards, tiles) keep it; others stagger within the batch.
            if (!item.style.transitionDelay) {
                item.style.transitionDelay = `${Math.min(step, MAX_STEPS) * STAGGER_MS}ms`;
                item.addEventListener('transitionend', () => { item.style.transitionDelay = ''; }, { once: true });
            }
            item.classList.add('in-view');
        });
    };

    const observer = new IntersectionObserver(
        (entries) => {
            const visible = entries.filter((entry) => entry.isIntersecting).map((entry) => entry.target);
            visible.forEach((target) => observer.unobserve(target));
            reveal(visible);
        },
        { threshold: 0.12 },
    );
    items.forEach((item) => observer.observe(item));

    // Safety net: anything already on screen after load is revealed even if the observer was slow.
    window.setTimeout(() => {
        items.forEach((item) => {
            if (!item.classList.contains('in-view') && item.getBoundingClientRect().top < window.innerHeight) {
                observer.unobserve(item);
                item.classList.add('in-view');
            }
        });
    }, 2500);
}
