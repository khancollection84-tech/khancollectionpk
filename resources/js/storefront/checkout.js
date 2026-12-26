// Checkout: collapsible mobile order summary + double-submit guard on the COD form.
export function initCheckout() {
    const summary = document.querySelector('[data-summary]');
    if (summary) {
        const toggle = summary.querySelector('[data-summary-toggle]');
        const body = summary.querySelector('[data-summary-body]');
        const chevron = summary.querySelector('[data-summary-chevron]');
        const label = summary.querySelector('[data-summary-label]');

        toggle.addEventListener('click', () => {
            const open = body.classList.toggle('open');
            toggle.setAttribute('aria-expanded', String(open));
            chevron.classList.toggle('rotate-180', open);
            label.textContent = open ? 'Hide Order Summary' : 'Show Order Summary';
        });
    }

    const form = document.querySelector('[data-checkout-form]');
    if (form) {
        form.addEventListener('submit', (event) => {
            const submit = form.querySelector('[data-checkout-submit]');
            if (form.dataset.submitting === '1') {
                event.preventDefault();
                return;
            }
            form.dataset.submitting = '1';
            if (submit) {
                submit.setAttribute('aria-busy', 'true');
                submit.classList.add('opacity-60');
            }
        });
    }
}
