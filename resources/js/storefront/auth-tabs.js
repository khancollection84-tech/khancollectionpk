// Account page: Sign In / Create Account / Forgot tabs (all forms are real server-side POST forms).
export function initAuthTabs() {
    const root = document.querySelector('[data-auth]');
    if (!root) return;

    const tabs = [...root.querySelectorAll('[role="tab"][data-auth-tab]')];
    const panels = [...root.querySelectorAll('[data-auth-panel]')];

    const show = (name) => {
        panels.forEach((panel) => panel.classList.toggle('hidden', panel.dataset.authPanel !== name));
        tabs.forEach((tab) => tab.setAttribute('aria-selected', String(tab.dataset.authTab === name)));
    };

    root.querySelectorAll('[data-auth-tab]').forEach((trigger) => trigger.addEventListener('click', () => show(trigger.dataset.authTab)));
    show(root.dataset.authStart || 'login');
}
