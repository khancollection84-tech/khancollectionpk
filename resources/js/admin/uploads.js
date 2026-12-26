// Product images: drag-and-drop zone with previews (client hints only — the server validates strictly)
// and drag-to-reorder of saved images (first = primary, second = hover).

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

const MB = 1048576;
const mb = (bytes) => `${Number((bytes / MB).toFixed(1))} MB`;

/** Decodes the file once to learn its real size in pixels; null when the browser cannot read it. */
function measure(file) {
    return new Promise((resolve) => {
        const url = URL.createObjectURL(file);
        const img = new Image();
        img.onload = () => resolve({ url, width: img.naturalWidth, height: img.naturalHeight });
        img.onerror = () => {
            URL.revokeObjectURL(url);
            resolve(null);
        };
        img.src = url;
    });
}

function initDropzone(zone) {
    const input = zone.querySelector('input[type="file"]');
    const list = document.querySelector(zone.dataset.previews);
    const errors = document.querySelector(zone.dataset.errors);
    const maxFiles = Number(zone.dataset.max || 8);
    const maxBytes = Number(zone.dataset.maxBytes || 10 * MB);
    const maxTotal = Number(zone.dataset.maxTotal || 0); // 0 = no server limit on the whole form
    const minPx = Number(zone.dataset.minPx || 600);
    const existing = Number(zone.dataset.existing || 0);
    const allowed = ['image/jpeg', 'image/png', 'image/webp'];
    let picked = []; // [{ file, url }]

    const showErrors = (problems) => {
        errors.replaceChildren(...problems.map((text) => {
            const line = document.createElement('p');
            line.className = 'adm-error';
            line.textContent = text;
            return line;
        }));
        zone.classList.toggle('is-invalid', problems.length > 0);
    };

    const sync = () => {
        const dt = new DataTransfer();
        picked.forEach(({ file }) => dt.items.add(file));
        input.files = dt.files;

        list.replaceChildren(...picked.map((item) => {
            const cell = document.createElement('div');
            cell.className = 'adm-thumb';
            const img = document.createElement('img');
            img.className = 'h-full w-full object-cover';
            img.alt = '';
            img.src = item.url;
            const rm = document.createElement('button');
            rm.type = 'button';
            rm.textContent = '×';
            rm.setAttribute('aria-label', `Remove ${item.file.name}`);
            rm.className = 'absolute top-1.5 right-1.5 flex h-6 w-6 items-center justify-center bg-ink text-sm text-white';
            rm.addEventListener('click', () => {
                URL.revokeObjectURL(item.url);
                picked = picked.filter((other) => other !== item);
                showErrors([]);
                sync();
            });
            cell.append(img, rm);
            return cell;
        }));
    };

    const add = async (incoming) => {
        const problems = [];

        for (const file of incoming) {
            const total = picked.reduce((sum, item) => sum + item.file.size, 0) + file.size;

            if (!allowed.includes(file.type)) {
                problems.push(`${file.name} is not a JPG, PNG or WebP photo.`);
            } else if (file.size > maxBytes) {
                problems.push(`${file.name} is ${mb(file.size)} — too large. Use up to ${mb(maxBytes)} per photo.`);
            } else if (existing + picked.length >= maxFiles) {
                problems.push(`${file.name} was not added: a product can have at most ${maxFiles} photos.`);
            } else if (maxTotal && total > maxTotal - MB / 2) {
                problems.push(`${file.name} was not added: this server accepts ${mb(maxTotal)} per save. Save these photos first, then add the rest.`);
            } else {
                const size = await measure(file);
                if (!size) {
                    problems.push(`${file.name} looks damaged and could not be read. Export or download it again.`);
                } else if (Math.min(size.width, size.height) < minPx) {
                    URL.revokeObjectURL(size.url);
                    problems.push(`${file.name} is ${size.width}×${size.height} px — too small and will look blurry. Use at least ${minPx}×${minPx} px (recommended 1200×1600 px, portrait 3:4).`);
                } else {
                    picked.push({ file, url: size.url });
                }
            }
        }

        showErrors([...new Set(problems)]);
        sync();
    };

    input.addEventListener('change', () => {
        const files = [...input.files];
        sync(); // the picker replaced the list: put back what was already chosen while the new files are checked
        add(files);
    });

    ['dragenter', 'dragover'].forEach((t) => zone.addEventListener(t, (e) => {
        e.preventDefault();
        zone.classList.add('is-over');
    }));
    ['dragleave', 'drop'].forEach((t) => zone.addEventListener(t, (e) => {
        e.preventDefault();
        zone.classList.remove('is-over');
    }));
    zone.addEventListener('drop', (e) => add([...e.dataTransfer.files]));
}

function initReorder(grid) {
    let dragged = null;

    const labels = () => grid.querySelectorAll('[data-image-id]').forEach((el, i) => {
        const tag = el.querySelector('[data-image-tag]');
        if (tag) tag.textContent = i === 0 ? 'Primary' : i === 1 ? 'Hover' : '';
        tag?.classList.toggle('hidden', i > 1);
    });

    grid.querySelectorAll('[data-image-id]').forEach((el) => {
        el.draggable = true;
        el.addEventListener('dragstart', () => {
            dragged = el;
            el.classList.add('is-dragging');
        });
        el.addEventListener('dragend', async () => {
            el.classList.remove('is-dragging');
            dragged = null;
            labels();

            const order = [...grid.querySelectorAll('[data-image-id]')].map((n) => Number(n.dataset.imageId));
            try {
                await fetch(grid.dataset.reorderUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': csrf() },
                    body: JSON.stringify({ order }),
                });
            } catch {
                /* order will simply reload from the server next visit */
            }
        });
        el.addEventListener('dragover', (e) => {
            e.preventDefault();
            if (!dragged || dragged === el) return;
            const after = e.clientX > el.getBoundingClientRect().left + el.offsetWidth / 2;
            grid.insertBefore(dragged, after ? el.nextSibling : el);
        });
    });
}

export function initUploads() {
    document.querySelectorAll('[data-dropzone]').forEach(initDropzone);
    document.querySelectorAll('[data-image-grid]').forEach(initReorder);
}
