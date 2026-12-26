// Product form → Colors: add, reorder and remove rows, keep the picker and its hex code in step, photo dropdown.
// Nothing is saved here: the rows are ordinary fields of the product form, in the order they appear.
const HEX = /^#[0-9a-f]{6}$/i;

export function initColors() {
    const box = document.querySelector('[data-colors]');
    if (!box) return;

    const list = box.querySelector('[data-color-list]');
    const template = box.querySelector('[data-color-template]');
    const addButton = box.querySelector('[data-color-add]');
    const max = Number(box.dataset.max);
    let next = Number(list.dataset.next);

    const refresh = () => {
        const rows = [...list.children];
        rows.forEach((row, i) => {
            row.querySelector('[data-color-move="-1"]').disabled = i === 0;
            row.querySelector('[data-color-move="1"]').disabled = i === rows.length - 1;
        });
        box.querySelector('[data-color-head]').classList.toggle('sm:grid', rows.length > 0);
        box.querySelector('[data-color-count]').textContent = rows.length ? `${rows.length} ${rows.length === 1 ? 'color' : 'colors'}` : '';
        addButton.disabled = rows.length >= max;
    };

    const add = () => {
        list.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__i__', String(next++)));
        const row = list.lastElementChild;
        row.classList.add('is-new');
        refresh();
        row.querySelector('[data-color-name]').focus();
    };

    const move = (button) => {
        const row = button.closest('[data-color-row]');
        if (button.dataset.colorMove === '-1') row.previousElementSibling?.before(row);
        else row.nextElementSibling?.after(row);
        refresh();
        (button.disabled ? row.querySelector('[data-color-move]:not(:disabled)') : button)?.focus();
    };

    const remove = (row) => {
        const neighbour = row.nextElementSibling || row.previousElementSibling;
        row.remove();
        refresh();
        (neighbour?.querySelector('[data-color-remove]') || addButton).focus();
    };

    const closePhotos = (except = null) => box.querySelectorAll('[data-photo-pick][open]').forEach((pick) => {
        if (pick !== except) pick.open = false;
    });

    box.addEventListener('click', (event) => {
        const button = event.target.closest('button');
        if (!button) return;
        if (button === addButton) add();
        else if (button.dataset.colorMove) move(button);
        else if ('colorRemove' in button.dataset) remove(button.closest('[data-color-row]'));
    });

    box.addEventListener('input', ({ target }) => {
        const row = target.closest('[data-color-row]');
        if ('colorPicker' in target.dataset) {
            row.querySelector('[data-color-hex]').value = target.value.toUpperCase();
        } else if ('colorHex' in target.dataset) {
            if (/^[0-9a-f]{6}$/i.test(target.value)) target.value = `#${target.value}`; // pasted without the #
            if (HEX.test(target.value)) row.querySelector('[data-color-picker]').value = target.value.toLowerCase();
        }
    });

    box.addEventListener('change', ({ target }) => {
        const pick = target.closest('[data-photo-pick]');
        if (!pick) return;
        const thumb = pick.querySelector('[data-photo-thumb]');
        if (target.dataset.src) thumb.src = target.dataset.src;
        else thumb.removeAttribute('src');
        thumb.classList.toggle('hidden', !target.dataset.src);
        pick.querySelector('[data-photo-none]').classList.toggle('hidden', Boolean(target.dataset.src));
    });

    // One photo menu at a time. A click on a photo, a click elsewhere or Escape closes it (arrow keys keep it open).
    document.addEventListener('click', (event) => {
        const option = event.target.closest('.adm-photo-option');
        if (option && event.detail > 0) option.closest('[data-photo-pick]').open = false;
        else if (!option) closePhotos(event.target.closest('[data-photo-pick]'));
    });
    box.addEventListener('keydown', (event) => {
        const pick = event.target.closest('[data-photo-pick][open]');
        if (event.key !== 'Escape' || !pick) return;
        pick.open = false;
        pick.querySelector('summary').focus();
    });

    refresh();
}
