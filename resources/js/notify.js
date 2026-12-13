export function showToast(type = 'info', message = '', options = {}) {
    const allowed = ['success', 'error', 'warning', 'info'];
    const tone = allowed.includes(type) ? type : 'info';
    let container = document.getElementById('sl-toast-container');
    if (!container) {
        container = document.createElement('div');
        container.id = 'sl-toast-container';
        container.className = 'sl-toast-container';
        container.setAttribute('aria-live', 'polite');
        container.setAttribute('aria-atomic', 'false');
        document.body.appendChild(container);
    }

    while (container.children.length >= 4) {
        container.firstElementChild?.remove();
    }

    const toast = document.createElement('div');
    toast.className = `sl-toast sl-toast-${tone}`;
    toast.setAttribute('role', tone === 'error' ? 'alert' : 'status');

    const icon = document.createElement('span');
    icon.className = 'sl-toast-icon';
    icon.setAttribute('aria-hidden', 'true');
    icon.textContent = { success: '✓', error: '!', warning: '!', info: 'i' }[tone];

    const body = document.createElement('div');
    body.className = 'sl-toast-body';
    if (options.title) {
        const title = document.createElement('div');
        title.className = 'sl-toast-title';
        title.textContent = String(options.title);
        body.appendChild(title);
    }
    const text = document.createElement('div');
    text.className = 'sl-toast-message';
    text.textContent = String(message);
    body.appendChild(text);

    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'sl-toast-close';
    close.setAttribute('aria-label', 'Close notification');
    close.textContent = '×';

    toast.append(icon, body, close);
    container.appendChild(toast);

    let dismissed = false;
    let timer = null;
    const duration = Number(options.duration) || (tone === 'error' ? 7000 : 5000);

    const dismiss = () => {
        if (dismissed) return;
        dismissed = true;
        if (timer) window.clearTimeout(timer);
        toast.classList.add('sl-toast-leaving');
        window.setTimeout(() => toast.remove(), 180);
    };

    const start = () => {
        if (timer) window.clearTimeout(timer);
        timer = window.setTimeout(dismiss, duration);
    };
    const pause = () => {
        if (timer) window.clearTimeout(timer);
    };

    close.addEventListener('click', dismiss);
    toast.addEventListener('mouseenter', pause);
    toast.addEventListener('mouseleave', start);
    if (typeof options.onClick === 'function') {
        toast.addEventListener('click', (event) => {
            if (event.target === close) return;
            options.onClick();
            dismiss();
        });
    }
    start();
    return dismiss;
}

export function confirmDialog(message, options = {}) {
    return new Promise((resolve) => {
        const backdrop = document.createElement('div');
        backdrop.className = 'sl-confirm-backdrop';
        backdrop.setAttribute('role', 'presentation');

        const dialog = document.createElement('div');
        dialog.className = 'sl-confirm-dialog';
        dialog.setAttribute('role', 'dialog');
        dialog.setAttribute('aria-modal', 'true');
        dialog.setAttribute('aria-label', options.title || 'Please confirm');

        const title = document.createElement('h2');
        title.className = 'sl-confirm-title';
        title.textContent = options.title || 'Please confirm';

        const text = document.createElement('p');
        text.className = 'sl-confirm-message';
        text.textContent = String(message);

        const actions = document.createElement('div');
        actions.className = 'sl-confirm-actions';
        const cancel = document.createElement('button');
        cancel.type = 'button';
        cancel.className = 'sl-confirm-cancel';
        cancel.textContent = 'Cancel';
        const confirm = document.createElement('button');
        confirm.type = 'button';
        confirm.className = `sl-confirm-ok${options.danger ? ' sl-confirm-danger' : ''}`;
        confirm.textContent = options.confirmText || 'Confirm';
        actions.append(cancel, confirm);
        dialog.append(title, text, actions);
        backdrop.appendChild(dialog);
        document.body.appendChild(backdrop);

        const previousFocus = document.activeElement;
        const focusables = () => [...dialog.querySelectorAll('button:not([disabled])')];

        const close = (value) => {
            backdrop.remove();
            document.removeEventListener('keydown', keyHandler, true);
            if (previousFocus && typeof previousFocus.focus === 'function') previousFocus.focus();
            resolve(value);
        };

        const keyHandler = (event) => {
            if (event.key === 'Escape') {
                event.preventDefault();
                close(false);
                return;
            }
            if (event.key !== 'Tab') return;
            const items = focusables();
            if (!items.length) return;
            const first = items[0];
            const last = items[items.length - 1];
            if (event.shiftKey && document.activeElement === first) {
                event.preventDefault();
                last.focus();
            } else if (!event.shiftKey && document.activeElement === last) {
                event.preventDefault();
                first.focus();
            }
        };

        cancel.addEventListener('click', () => close(false));
        confirm.addEventListener('click', () => close(true));
        backdrop.addEventListener('mousedown', (event) => {
            if (event.target === backdrop) close(false);
        });
        document.addEventListener('keydown', keyHandler, true);
        cancel.focus();
    });
}

window.showToast = showToast;
window.confirmDialog = confirmDialog;
window.alert = function (message) {
    showToast('info', String(message));
};

document.addEventListener('submit', async function (event) {
    const form = event.target;
    if (!(form instanceof HTMLFormElement) || !form.hasAttribute('data-confirm')) return;
    if (form.dataset.confirmed === '1') {
        delete form.dataset.confirmed;
        return;
    }

    event.preventDefault();
    event.stopImmediatePropagation();
    const submitter = event.submitter;
    const message = form.getAttribute('data-confirm') || 'Are you sure?';
    const confirmed = await confirmDialog(message, {
        title: 'Please confirm',
        confirmText: 'Confirm',
        danger: true,
    });
    if (!confirmed) return;
    form.dataset.confirmed = '1';
    if (submitter && form.contains(submitter)) {
        form.requestSubmit(submitter);
    } else {
        form.requestSubmit();
    }
}, true);

function relativeTime(iso) {
    if (!iso) return '';
    const seconds = Math.max(0, Math.floor((Date.now() - new Date(iso).getTime()) / 1000));
    if (seconds < 60) return 'Just now';
    const minutes = Math.floor(seconds / 60);
    if (minutes < 60) return `${minutes}m ago`;
    const hours = Math.floor(minutes / 60);
    if (hours < 24) return `${hours}h ago`;
    const days = Math.floor(hours / 24);
    return `${days}d ago`;
}

export function notificationBellComponent() {
    return {
        open: false,
        unreadCount: 0,
        items: [],
        initialLoad: true,
        userId: document.body.dataset.userId || 'anonymous',
        timer: null,

        init() {
            this.load(false);
            this.timer = window.setInterval(() => {
                if (!document.hidden) this.load(true);
            }, 20000);
            document.addEventListener('visibilitychange', () => {
                if (!document.hidden) this.load(true);
            });
        },

        async load(showNew) {
            try {
                const response = await fetch('/notifications', {
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                });
                if (!response.ok) return;
                const payload = await response.json();
                this.unreadCount = payload.unread_count;
                this.items = payload.items;
                const key = `sl-shown-notifications:${this.userId}`;
                let shown = [];
                try { shown = JSON.parse(localStorage.getItem(key) || '[]'); } catch (_) { shown = []; }
                const shownSet = new Set(shown);

                for (const item of payload.items) {
                    if (item.read) continue;
                    if (shownSet.has(item.id)) continue;
                    shownSet.add(item.id);
                    if (showNew && this.initialLoad === false) {
                        showToast(item.type || 'info', item.message || '', { title: item.title || 'Notification', onClick: item.url ? () => { window.location.href = item.url; } : undefined });
                    }
                }

                localStorage.setItem(key, JSON.stringify([...shownSet].slice(-200)));
                this.initialLoad = false;
            } catch (_) {}
        },

        async markAllRead() {
            try {
                const response = await fetch('/notifications/read-all', {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                });
                if (response.ok) {
                    this.unreadCount = 0;
                    this.items = this.items.map(item => ({ ...item, read: true }));
                }
            } catch (_) {}
        },

        async openItem(item) {
            try {
                await fetch(`/notifications/${encodeURIComponent(item.id)}/read`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '' },
                });
            } catch (_) {}
            item.read = true;
            this.unreadCount = Math.max(0, this.unreadCount - 1);
            this.open = false;
            if (item.url) window.location.href = item.url;
        },

        relativeTime,
    };
}

window.notificationBellComponent = notificationBellComponent;
