// Transparent -> solid white header on scroll (home page only: data-transparent="true").
export function initHeader() {
    const header = document.querySelector('.site-header[data-transparent="true"]');
    if (!header) return;

    const THRESHOLD = 50;
    // classList.toggle is a no-op when the state is unchanged, so no throttling is needed.
    const update = () => header.classList.toggle('is-solid', window.scrollY > THRESHOLD);

    window.addEventListener('scroll', update, { passive: true });
    update();
}
