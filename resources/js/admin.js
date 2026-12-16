/**
 * Admin single-page-app layer.
 *
 * The admin screens used to be plain forms: every save posted the page and
 * re-rendered it from scratch, which was slow and threw away scroll position
 * and open menus. These helpers talk to the admin JSON API and let the pages
 * patch themselves in place.
 */

const csrf = () => document.querySelector('meta[name="csrf-token"]')?.content ?? '';

/**
 * Send a request to the admin API.
 * Resolves with the parsed body, or throws an Error carrying the message.
 */
export async function api(url, { method = 'GET', body = null, form = null } = {}) {
    const options = {
        method,
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': csrf(),
        },
    };

    if (form) {
        options.body = form;
    } else if (body !== null) {
        options.headers['Content-Type'] = 'application/json';
        options.body = JSON.stringify(body);
    }

    let res;
    try {
        res = await fetch(url, options);
    } catch (e) {
        throw new Error('Network error — check your connection and try again.');
    }

    let data = {};
    try {
        data = await res.json();
    } catch {
        // A non-JSON body usually means the session expired and Laravel
        // returned a redirect to the login page.
        if (res.status === 401 || res.status === 403 || res.redirected) {
            throw new Error('Your session expired. Reload the page and sign in again.');
        }
        throw new Error(`Unexpected response (HTTP ${res.status}).`);
    }

    if (!res.ok || data.ok === false) {
        const message = data.message
            ?? (data.errors ? Object.values(data.errors).flat().join(' ') : null)
            ?? `Request failed (HTTP ${res.status}).`;
        throw new Error(message);
    }

    return data;
}

/* ------------------------------------------------------------------ */
/* Toasts                                                              */
/* ------------------------------------------------------------------ */

let toastHost = null;

function host() {
    if (!toastHost) {
        toastHost = document.createElement('div');
        toastHost.id = 'admin-toasts';
        toastHost.className = 'pointer-events-none fixed bottom-5 right-5 z-[100] flex w-[min(24rem,calc(100vw-2.5rem))] flex-col gap-2';
        document.body.appendChild(toastHost);
    }
    return toastHost;
}

/** Show a toast. `kind` is 'ok' | 'error' | 'info'. */
export function toast(message, kind = 'ok') {
    const el = document.createElement('div');
    const tone = {
        ok: 'border-emerald-500/30 bg-emerald-500/10 text-emerald-200',
        error: 'border-red-500/30 bg-red-500/10 text-red-200',
        info: 'border-white/15 bg-white/[0.06] text-white/90',
    }[kind] || '';

    el.className = `pointer-events-auto rounded-xl border ${tone} px-4 py-3 text-sm shadow-[0_18px_40px_-16px_rgba(0,0,0,.9)] backdrop-blur transition-all duration-300 translate-y-2 opacity-0`;
    el.innerHTML = `<div class="flex items-start gap-2"><span class="mt-0.5 shrink-0">${
        kind === 'ok' ? '✓' : kind === 'error' ? '!' : 'i'
    }</span><span class="leading-snug">${escapeHtml(message)}</span></div>`;

    host().appendChild(el);
    requestAnimationFrame(() => {
        el.classList.remove('translate-y-2', 'opacity-0');
    });

    const life = kind === 'error' ? 6000 : 3200;
    setTimeout(() => {
        el.classList.add('translate-y-2', 'opacity-0');
        setTimeout(() => el.remove(), 320);
    }, life);
}

export function escapeHtml(value) {
    return String(value ?? '').replace(/[&<>"']/g, (c) => (
        { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]
    ));
}

/* ------------------------------------------------------------------ */
/* Button state                                                        */
/* ------------------------------------------------------------------ */

/**
 * Run an async action while showing a spinner on the button.
 * Disables the button so a double click cannot fire the request twice.
 */
export async function withBusy(button, fn) {
    if (!button) return fn();

    const original = button.innerHTML;
    button.disabled = true;
    button.classList.add('opacity-60', 'pointer-events-none');
    button.innerHTML = '<span class="inline-flex items-center gap-2"><span class="admin-spinner"></span>Saving…</span>';

    try {
        return await fn();
    } finally {
        button.disabled = false;
        button.classList.remove('opacity-60', 'pointer-events-none');
        button.innerHTML = original;
    }
}

/**
 * Debounce a function — used so typing in a field does not fire a request
 * on every keystroke.
 */
export function debounce(fn, wait = 500) {
    let timer;
    return (...args) => {
        clearTimeout(timer);
        timer = setTimeout(() => fn(...args), wait);
    };
}

/**
 * Autosave a form field.
 *
 * Saves quietly in the background, showing a small "Saved" hint instead of a
 * toast, so the admin can type without being interrupted.
 */
export function autosaveField(input, { url, method = 'PUT', build, onSaved } = {}) {
    const save = debounce(async () => {
        try {
            const data = await api(url, { method, body: build(input) });
            onSaved?.(data, input);
        } catch (e) {
            toast(e.message, 'error');
        }
    }, 700);

    input.addEventListener('change', save);
    // Ctrl/Cmd+S saves immediately instead of waiting for the debounce.
    input.addEventListener('keydown', (e) => {
        if ((e.metaKey || e.ctrlKey) && e.key === 'Enter') {
            e.preventDefault();
            save();
        }
    });
}
