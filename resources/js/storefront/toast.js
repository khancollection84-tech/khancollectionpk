// Luxury toast. Usage: showToast('Added to Shopping Bag') — or showToast(message, 4200, { error: true }) for a red error notice.
let timer;

export function showToast(message, duration = 2600, { error = false } = {}) {
    const toast = document.getElementById('toast');
    if (!toast) return;

    if (message) toast.textContent = message;
    toast.classList.toggle('is-error', error);
    toast.setAttribute('role', error ? 'alert' : 'status');
    toast.classList.add('is-visible');
    clearTimeout(timer);
    timer = setTimeout(() => toast.classList.remove('is-visible'), duration);
}

window.addEventListener('storefront:toast', (event) => showToast(event.detail));
