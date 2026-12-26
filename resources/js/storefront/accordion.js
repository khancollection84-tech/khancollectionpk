// Generic accordion: <button data-accordion-toggle> followed by <div class="acc-body">.
export function initAccordions() {
    document.querySelectorAll('[data-accordion-toggle]').forEach((button) => {
        button.addEventListener('click', () => {
            const body = button.nextElementSibling;
            const open = body.classList.toggle('open');
            button.querySelector('.acc-icon')?.classList.toggle('rotated', open);
            button.setAttribute('aria-expanded', String(open));
        });
    });
}
