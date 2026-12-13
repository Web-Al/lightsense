// Small shared UI behaviour: mobile menu and show/hide password.

const toastDefaults = {
    success: { title: 'Success', icon: '\u2713' },
    info: { title: 'Notice', icon: 'i' },
    warning: { title: 'Please note', icon: '!' },
    error: { title: 'Something went wrong', icon: '!' },
};

function initializeToasts() {
    const region = document.getElementById('toast-region');
    if (!region) return;

    function dismiss(toast) {
        if (!toast || toast.dataset.toastClosing === 'true') return;

        toast.dataset.toastClosing = 'true';
        toast.classList.add('is-leaving');
        toast.addEventListener('animationend', () => toast.remove(), { once: true });
        window.setTimeout(() => toast.remove(), 250);
    }

    function scheduleDismissal(toast) {
        const duration = Number(toast.dataset.toastDuration ?? 3000);
        if (!Number.isFinite(duration) || duration <= 0) return;

        let remaining = duration;
        let startedAt = 0;
        let timer = null;

        const start = () => {
            if (toast.dataset.toastClosing === 'true' || timer !== null) return;
            startedAt = Date.now();
            timer = window.setTimeout(() => dismiss(toast), remaining);
        };

        const pause = () => {
            if (timer === null) return;
            window.clearTimeout(timer);
            timer = null;
            remaining = Math.max(0, remaining - (Date.now() - startedAt));
        };

        toast.addEventListener('mouseenter', pause);
        toast.addEventListener('mouseleave', start);
        toast.addEventListener('focusin', pause);
        toast.addEventListener('focusout', (event) => {
            if (!toast.contains(event.relatedTarget)) start();
        });

        start();
    }

    function createToast({ type = 'info', title, message, duration = 3000 } = {}) {
        const safeType = Object.hasOwn(toastDefaults, type) ? type : 'info';
        const defaults = toastDefaults[safeType];
        const toast = document.createElement('article');
        const icon = document.createElement('span');
        const content = document.createElement('div');
        const heading = document.createElement('p');
        const body = document.createElement('p');
        const close = document.createElement('button');

        toast.className = `toast-card toast-card--${safeType}`;
        toast.dataset.toast = '';
        toast.dataset.toastType = safeType;
        toast.dataset.toastDuration = String(duration);
        toast.setAttribute('role', safeType === 'error' ? 'alert' : 'status');

        icon.className = 'toast-icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.textContent = defaults.icon;

        content.className = 'min-w-0 flex-1';
        heading.className = 'toast-title';
        heading.textContent = title || defaults.title;
        body.className = 'toast-message';
        body.textContent = message || '';

        close.type = 'button';
        close.className = 'toast-close';
        close.dataset.toastDismiss = '';
        close.setAttribute('aria-label', 'Dismiss notification');
        close.textContent = '\u00D7';

        content.append(heading, body);
        toast.append(icon, content, close);
        region.prepend(toast);
        scheduleDismissal(toast);

        return toast;
    }

    region.querySelectorAll('[data-toast]').forEach(scheduleDismissal);
    document.querySelectorAll('[data-toast-request]').forEach((request) => {
        createToast({
            type: request.dataset.toastType,
            title: request.dataset.toastTitle,
            message: request.dataset.toastMessage,
            duration: Number(request.dataset.toastDuration ?? 3000),
        });
        request.remove();
    });

    region.addEventListener('click', async (event) => {
        const dismissButton = event.target.closest('[data-toast-dismiss]');
        if (dismissButton) {
            dismiss(dismissButton.closest('[data-toast]'));
            return;
        }

        const copyButton = event.target.closest('[data-toast-copy]');
        if (!copyButton) return;

        try {
            await copyText(copyButton.dataset.toastCopy);
            copyButton.textContent = 'Copied';
            const status = copyButton.parentElement.querySelector('[data-toast-copy-status]');
            if (status) status.textContent = 'Device key copied to clipboard.';
        } catch {
            createToast({ type: 'error', message: 'Could not copy the key. Select and copy it manually.' });
        }
    });

    window.LightSenseToast = {
        show: createToast,
        dismiss: (toast) => dismiss(toast),
    };
}

async function copyText(value) {
    if (navigator.clipboard?.writeText) {
        await navigator.clipboard.writeText(value);
        return;
    }

    const field = document.createElement('textarea');
    field.value = value;
    field.setAttribute('readonly', '');
    field.style.position = 'fixed';
    field.style.opacity = '0';
    document.body.appendChild(field);
    field.select();
    const copied = document.execCommand('copy');
    field.remove();

    if (!copied) throw new Error('Clipboard copy failed.');
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeToasts, { once: true });
} else {
    initializeToasts();
}

document.addEventListener('click', (event) => {
    // Mobile navigation (hamburger)
    const menuButton = event.target.closest('[data-menu-toggle]');
    if (menuButton) {
        const menu = document.getElementById(menuButton.dataset.menuToggle);
        if (menu) {
            const open = !menu.classList.toggle('hidden');
            menuButton.setAttribute('aria-expanded', String(open));
            menuButton.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        }
        return;
    }

    // Tapping a link inside the mobile menu closes it
    const menuLink = event.target.closest('#mobile-menu a');
    if (menuLink) {
        document.getElementById('mobile-menu')?.classList.add('hidden');
        document.querySelector('[data-menu-toggle]')?.setAttribute('aria-expanded', 'false');
        return;
    }

    // Show / hide password
    const eye = event.target.closest('[data-password-toggle]');
    if (eye) {
        const input = document.getElementById(eye.dataset.passwordToggle);
        if (!input) return;

        const reveal = input.type === 'password';
        input.type = reveal ? 'text' : 'password';
        eye.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
        eye.querySelector('[data-eye-on]')?.classList.toggle('hidden', reveal);
        eye.querySelector('[data-eye-off]')?.classList.toggle('hidden', !reveal);
    }
});

// System confirmation dialog (replaces native browser confirm())
(() => {
    function getElements() {
        const dialog = document.getElementById('ls-confirm-dialog');
        if (!dialog) return null;
        return {
            dialog,
            title: document.getElementById('ls-confirm-title'),
            message: document.getElementById('ls-confirm-message'),
            itemWrap: document.getElementById('ls-confirm-item-wrap'),
            itemLabel: document.getElementById('ls-confirm-item-label'),
            item: document.getElementById('ls-confirm-item'),
            cancel: document.getElementById('ls-confirm-cancel'),
            accept: document.getElementById('ls-confirm-accept'),
        };
    }

    function ask({
        title = 'Confirm deletion',
        message = 'This action cannot be undone.',
        itemLabel = 'Item:',
        item = '',
        confirmText = 'Delete',
        cancelText = 'Cancel',
    } = {}) {
        const els = getElements();
        if (!els || typeof els.dialog.showModal !== 'function') {
            return Promise.resolve(window.confirm(message));
        }

        els.title.textContent = title;
        els.message.textContent = message;
        els.accept.textContent = confirmText;
        els.cancel.textContent = cancelText;

        if (item) {
            els.itemLabel.textContent = itemLabel;
            els.item.textContent = item;
            els.itemWrap.classList.remove('hidden');
        } else {
            els.itemWrap.classList.add('hidden');
        }

        return new Promise((resolve) => {
            let settled = false;
            const finish = (confirmed) => {
                if (settled) return;
                settled = true;
                els.accept.removeEventListener('click', onAccept);
                els.cancel.removeEventListener('click', onCancel);
                els.dialog.removeEventListener('cancel', onCancel);
                els.dialog.removeEventListener('click', onBackdrop);
                if (els.dialog.open) els.dialog.close();
                resolve(confirmed);
            };
            const onAccept = () => finish(true);
            const onCancel = (e) => {
                if (e?.type === 'cancel') e.preventDefault();
                finish(false);
            };
            const onBackdrop = (e) => {
                if (e.target === els.dialog) finish(false);
            };

            els.accept.addEventListener('click', onAccept);
            els.cancel.addEventListener('click', onCancel);
            els.dialog.addEventListener('cancel', onCancel);
            els.dialog.addEventListener('click', onBackdrop);

            els.dialog.showModal();
            els.cancel.focus();
        });
    }

    window.LightSenseConfirm = { ask };

    document.addEventListener('submit', async (event) => {
        const form = event.target.closest('form[data-confirm]');
        if (!form || form.dataset.confirmBypass === 'true') return;

        event.preventDefault();
        const confirmed = await ask({
            title: form.dataset.confirmTitle || 'Confirm deletion',
            message: form.dataset.confirm || 'Are you sure you want to delete this item?',
            itemLabel: form.dataset.confirmItemLabel || 'Item:',
            item: form.dataset.confirmItem || '',
            confirmText: form.dataset.confirmButton || 'Delete',
        });

        if (confirmed) {
            form.dataset.confirmBypass = 'true';
            form.submit();
        }
    });
})();

// Inline client-side validation for login and registration forms
(() => {
    const emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
    const errorClasses = ['border-ember-dark', 'focus:border-ember-dark'];

    function setFieldError(form, name, message) {
        const input = form.elements.namedItem(name);
        const errorEl = form.querySelector(`[data-error-for="${name}"]`);

        if (input && input.type !== 'checkbox') {
            input.classList.toggle(errorClasses[0], Boolean(message));
            input.classList.toggle(errorClasses[1], Boolean(message));
            if (message) {
                input.setAttribute('aria-invalid', 'true');
            } else {
                input.removeAttribute('aria-invalid');
            }
        }

        if (errorEl) {
            errorEl.textContent = message || '';
            errorEl.classList.toggle('hidden', !message);
        }
    }

    function validateField(form, name) {
        const mode = form.dataset.authForm;
        const input = form.elements.namedItem(name);
        if (!input) return true;

        const value = input.type === 'checkbox' ? input.checked : input.value;
        const trimmed = typeof value === 'string' ? value.trim() : '';
        let message = '';

        if (name === 'name') {
            if (!trimmed) {
                message = 'Please enter a username.';
            } else if (trimmed.length < 3) {
                message = 'Username must be at least 3 characters.';
            } else if (trimmed.length > 20) {
                message = 'Username must not exceed 20 characters.';
            }
        } else if (name === 'email') {
            if (!trimmed) {
                message = 'Please enter your email address.';
            } else if (!emailPattern.test(trimmed)) {
                message = 'Please enter a valid email address.';
            }
        } else if (name === 'password') {
            if (!value) {
                message = 'Please enter a password.';
            } else if (value.length < 8) {
                message = 'Password must be at least 8 characters.';
            } else if (mode === 'register' || mode === 'reset-password') {
                if (!/[A-Z]/.test(value)) {
                    message = 'Password must include at least 1 uppercase letter (A-Z).';
                } else if (!/[a-z]/.test(value)) {
                    message = 'Password must include at least 1 lowercase letter (a-z).';
                } else if (!/\d/.test(value)) {
                    message = 'Password must include at least 1 number (0-9).';
                } else if (!/[@$!%*?&]/.test(value)) {
                    message = 'Password must include at least 1 special character (@$!%*?&).';
                }
            }
        } else if (name === 'password_confirmation') {
            const password = form.elements.namedItem('password')?.value || '';
            if (!value) {
                message = 'Please confirm your password.';
            } else if (value !== password) {
                message = 'Passwords do not match.';
            }
        } else if (name === 'terms') {
            if (!input.checked) {
                message = 'Please agree to the Terms of Service and Privacy Policy.';
            }
        }

        setFieldError(form, name, message);
        return !message;
    }

    const formFieldsByMode = {
        register: ['name', 'email', 'password', 'password_confirmation', 'terms'],
        login: ['email', 'password'],
        'forgot-password': ['email'],
        'reset-password': ['email', 'password', 'password_confirmation'],
    };

    document.querySelectorAll('[data-auth-form]').forEach((form) => {
        const fields = formFieldsByMode[form.dataset.authForm] ?? ['email', 'password'];

        form.addEventListener('submit', (event) => {
            let firstInvalid = null;
            for (const name of fields) {
                const valid = validateField(form, name);
                if (!valid && !firstInvalid) {
                    firstInvalid = form.elements.namedItem(name);
                }
            }

            if (form.dataset.authForm === 'register' && form.dataset.emailVerified !== 'true') {
                const emailInput = form.elements.namedItem('email');
                const currentError = form.querySelector('[data-error-for="email"]');
                if (!currentError || currentError.classList.contains('hidden')) {
                    setFieldError(form, 'email', 'Please verify your email address with the OTP code first.');
                }
                if (!firstInvalid) {
                    const otpPanel = form.querySelector('#otp-panel');
                    firstInvalid = otpPanel && !otpPanel.classList.contains('hidden')
                        ? form.querySelector('#otp') || emailInput
                        : emailInput;
                }
            }

            if (firstInvalid) {
                event.preventDefault();
                firstInvalid.focus();
            }
        });

        for (const name of fields) {
            const input = form.elements.namedItem(name);
            if (!input) continue;

            const eventName = input.type === 'checkbox' ? 'change' : 'input';
            input.addEventListener(eventName, () => {
                if (input.hasAttribute('aria-invalid') || !form.querySelector(`[data-error-for="${name}"]`)?.classList.contains('hidden')) {
                    validateField(form, name);
                }
                if (name === 'password' && (form.dataset.authForm === 'register' || form.dataset.authForm === 'reset-password')) {
                    const confirmEl = form.elements.namedItem('password_confirmation');
                    if (confirmEl && confirmEl.value) {
                        validateField(form, 'password_confirmation');
                    }
                }
            });
        }
    });
})();
