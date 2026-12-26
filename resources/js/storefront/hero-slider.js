// Home hero: fade slides, pagination bars, prev/next, autoplay (off for reduced motion / hidden tabs).
export function initHeroSlider() {
    const hero = document.querySelector('[data-hero]');
    if (!hero) return;

    const slides = [...hero.querySelectorAll('[data-hero-slide]')];
    const dots = [...hero.querySelectorAll('[data-hero-dot]')];
    if (slides.length < 2) return;

    const INTERVAL = 6500;
    let current = 0;
    let timer = null;

    const show = (index) => {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, i) => slide.classList.toggle('active', i === current));
        dots.forEach((dot, i) => {
            dot.classList.toggle('is-active', i === current);
            dot.toggleAttribute('aria-current', i === current);
        });
    };

    const stop = () => {
        clearInterval(timer);
        timer = null;
    };
    const start = () => {
        stop();
        if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) return;
        timer = setInterval(() => show(current + 1), INTERVAL);
    };
    const go = (index) => {
        show(index);
        start();
    };

    hero.querySelector('[data-hero-prev]')?.addEventListener('click', () => go(current - 1));
    hero.querySelector('[data-hero-next]')?.addEventListener('click', () => go(current + 1));
    dots.forEach((dot, i) => dot.addEventListener('click', () => go(i)));
    document.addEventListener('visibilitychange', () => (document.hidden ? stop() : start()));

    show(0);
    start();
}
