// Admin shell: live PKT clock, mobile sidebar, and the New Order bell (server-derived count, polled).

const PKT = 'Asia/Karachi';

function startClock() {
    const els = document.querySelectorAll('[data-pkt-clock]');
    if (!els.length) return;

    const date = new Intl.DateTimeFormat('en-GB', { timeZone: PKT, weekday: 'short', day: '2-digit', month: 'short', year: 'numeric' });
    const time = new Intl.DateTimeFormat('en-US', { timeZone: PKT, hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });

    const tick = () => {
        const now = new Date();
        const text = `${date.format(now)} • ${time.format(now)} PKT`;
        els.forEach((el) => (el.textContent = text));
    };

    tick();
    setInterval(tick, 1000);
}

function initSidebar() {
    const body = document.body;
    document.querySelectorAll('[data-sidebar-toggle]').forEach((b) => b.addEventListener('click', () => body.classList.toggle('sidebar-open')));
    document.querySelector('.adm-scrim')?.addEventListener('click', () => body.classList.remove('sidebar-open'));
    document.addEventListener('keydown', (e) => e.key === 'Escape' && body.classList.remove('sidebar-open'));
}

function initBell() {
    const bell = document.querySelector('[data-bell]');
    if (!bell) return;

    const badge = bell.querySelector('[data-bell-count]');
    const url = bell.dataset.countUrl;

    const render = (n) => {
        badge.textContent = n > 99 ? '99+' : String(n);
        badge.classList.toggle('hidden', n < 1);
        bell.setAttribute('aria-label', n > 0 ? `${n} new orders` : 'No new orders');
    };

    const poll = async () => {
        if (document.hidden) return;
        try {
            const res = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' });
            if (res.ok) render((await res.json()).unread ?? 0);
        } catch {
            /* offline — keep the last known count */
        }
    };

    setInterval(poll, 60000);
    document.addEventListener('visibilitychange', poll);
}

export function initChrome() {
    startClock();
    initSidebar();
    initBell();
}
