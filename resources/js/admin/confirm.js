// Any <form data-confirm="Message"> asks before submitting (cancel order, delete product, remove image…).

export function initConfirms() {
    document.addEventListener('submit', (event) => {
        const message = event.target?.dataset?.confirm;
        if (message && !window.confirm(message)) event.preventDefault();
    });
}
