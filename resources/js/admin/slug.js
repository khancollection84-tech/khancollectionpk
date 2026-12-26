// Slug helper for the category form.
//   [data-slug-form]            wrapper
//   [data-slug-source]          the name input
//   [data-slug-target]          the slug input
//   [data-slug-sync]            optional "Sync slug from name" button
// Create form (data-slug-auto): the slug follows the name until the admin edits it by hand.
// Edit form: the slug never changes on its own — only when "Sync slug from name" is pressed.

export function slugify(text) {
    return text
        .toLowerCase()
        .normalize('NFKD')
        .replace(/[\u0300-\u036f]/g, '')
        .replace(/&/g, ' and ')
        .replace(/[^a-z0-9]+/g, '-')
        .replace(/^-+|-+$/g, '')
        .slice(0, 80)
        .replace(/-+$/g, '');
}

export function initSlugs() {
    document.querySelectorAll('[data-slug-form]').forEach((form) => {
        const source = form.querySelector('[data-slug-source]');
        const target = form.querySelector('[data-slug-target]');
        const sync = form.querySelector('[data-slug-sync]');
        if (!source || !target) return;

        const preview = form.querySelector('[data-slug-preview]');
        const paint = () => {
            if (preview) preview.textContent = target.value.trim() || 'your-slug';
        };
        target.addEventListener('input', paint);

        let manual = target.value.trim() !== '';

        if (form.hasAttribute('data-slug-auto')) {
            source.addEventListener('input', () => {
                if (!manual) {
                    target.value = slugify(source.value);
                    paint();
                }
            });
            target.addEventListener('input', () => {
                manual = target.value.trim() !== '';
            });
        }

        sync?.addEventListener('click', () => {
            target.value = slugify(source.value);
            manual = true;
            target.dispatchEvent(new Event('input', { bubbles: true }));
        });
    });
}
