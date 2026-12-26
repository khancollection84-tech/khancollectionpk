// Native <dialog> confirmation modal. A trigger button names the dialog and carries the values to show:
//   <button data-modal-open="delete-category" data-action="/admin/categories/5" data-name="Chiffon" data-count="3">
// Elements inside the dialog marked [data-fill="name"] receive the matching data-* value as text.

export function initModals() {
    document.addEventListener('click', (event) => {
        const opener = event.target.closest('[data-modal-open]');
        if (opener) {
            const dialog = document.getElementById(opener.dataset.modalOpen);
            if (!dialog || typeof dialog.showModal !== 'function') return;

            dialog.querySelectorAll('[data-fill]').forEach((el) => {
                el.textContent = opener.dataset[el.dataset.fill] ?? '';
            });
            const form = dialog.querySelector('form');
            if (form && opener.dataset.action) form.action = opener.dataset.action;
            dialog.querySelectorAll('[data-when-count]').forEach((el) => {
                el.hidden = (opener.dataset.count ?? '0') === '0' && el.dataset.whenCount === 'some';
            });

            dialog.showModal();
            return;
        }

        if (event.target.closest('[data-modal-close]')) {
            event.target.closest('dialog')?.close();
            return;
        }

        // A click on the backdrop (the dialog element itself) dismisses it.
        if (event.target instanceof HTMLDialogElement && event.target.classList.contains('adm-modal')) {
            event.target.close();
        }
    });
}
