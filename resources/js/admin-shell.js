/**
 * Admin shell behaviour.
 *
 * Three jobs:
 *   1. Mobile drawer open/close.
 *   2. Sidebar filter.
 *   3. Single-page navigation — clicking a sidebar link swaps the page
 *      content in place instead of reloading the whole document, so moving
 *      between tabs is instant and the admin keeps their scroll position.
 */
document.addEventListener('DOMContentLoaded', () => {
    // --- Mobile drawer -------------------------------------------------
    const toggle = document.getElementById('admin-menu-toggle');
    const drawer = document.getElementById('admin-mobile-nav');
    if (toggle && drawer) {
        toggle.addEventListener('click', () => drawer.classList.toggle('hidden'));
    }

    // --- Sidebar filter ------------------------------------------------
    const search = document.getElementById('admin-nav-search');
    if (search) {
        const groups = [...document.querySelectorAll('.admin-nav-group')];
        const links = [...document.querySelectorAll('[data-nav-label]')];

        const apply = () => {
            const q = search.value.trim().toLowerCase();
            links.forEach((link) => {
                const match = !q || link.dataset.navLabel.includes(q);
                link.style.display = match ? '' : 'none';
            });
            // Hide a group heading when every link under it is filtered out.
            groups.forEach((group) => {
                const visible = [...group.querySelectorAll('[data-nav-label]')]
                    .some((l) => l.style.display !== 'none');
                group.style.display = visible ? '' : 'none';
            });
        };

        search.addEventListener('input', apply);

        // "/" focuses the filter, the way most dashboards do it.
        document.addEventListener('keydown', (e) => {
            if (e.key === '/' && !/^(INPUT|TEXTAREA|SELECT)$/.test(document.activeElement?.tagName ?? '')) {
                e.preventDefault();
                search.focus();
            }
        });
    }

    // --- Close the mobile drawer after following a link ----------------
    document.querySelectorAll('#admin-mobile-nav a').forEach((link) => {
        link.addEventListener('click', () => drawer?.classList.add('hidden'));
    });

    initSpaNavigation();
});

/**
 * Client-side navigation for the admin panel.
 *
 * A link click is intercepted, the target page is fetched as HTML, and the
 * <main> block plus the header title are swapped in place. The browser URL is
 * updated with the History API so the back button and refresh still work.
 *
 * Anything that is not a plain GET navigation — a form post, a file input, a
 * link with a target, an external host — is left to the browser.
 */
function initSpaNavigation() {
    // The shell is loaded once per document, but a client-side swap re-adds
    // the layout's script tags. Guard against wiring the listeners twice.
    if (window.__adminSpaReady) return;
    window.__adminSpaReady = true;

    const main = document.querySelector('main');
    if (!main) return;

    /** Show a progress bar while the next page loads. */
    const progress = document.createElement('div');
    progress.id = 'admin-nav-progress';
    progress.className = 'pointer-events-none fixed left-0 top-0 z-[90] h-0.5 w-0 bg-[var(--color-gold)] transition-[width] duration-200 opacity-0';
    document.body.appendChild(progress);

    let busy = false;

    const isInternal = (url) =>
        url.origin === window.location.origin
        && url.pathname.startsWith('/admin');

    const setProgress = (width, visible) => {
        progress.style.width = width;
        progress.style.opacity = visible ? '1' : '0';
    };

    const swap = (html) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');

        const nextMain = doc.querySelector('main');
        if (!nextMain) return false;

        // Swap the page body.
        main.innerHTML = nextMain.innerHTML;
        window.scrollTo({ top: 0, behavior: 'instant' });

        // Keep the header title in step with the new page.
        const title = doc.querySelector('header h1');
        const subtitle = doc.querySelector('header h1 + p');
        const currentTitle = document.querySelector('header h1');
        const currentSubtitle = document.querySelector('header h1 + p');
        if (currentTitle && title) currentTitle.textContent = title.textContent.trim();
        if (currentSubtitle && subtitle) currentSubtitle.textContent = subtitle.textContent.trim();

        // Mark the active nav item.
        document.querySelectorAll('#admin-nav .admin-nav-link').forEach((link) => {
            const href = new URL(link.href, window.location.origin);
            link.classList.toggle('is-active', href.pathname === window.location.pathname);
        });

        document.title = doc.title;
        return true;
    };

    /** Run any scripts the new page declared, so widgets still initialise. */
    const runScripts = (doc) => {
        doc.querySelectorAll('script[type="module"]').forEach((old) => {
            // The shell re-initialises itself; skip its own bundle so the
            // click and popstate listeners are not attached a second time.
            if (old.src && old.src.includes('admin-shell')) return;

            const script = document.createElement('script');
            script.type = 'module';
            script.src = old.src;
            script.textContent = old.textContent;
            document.body.appendChild(script);
            script.remove();
        });
    };

    /**
     * Re-run the per-page initialisers for the swapped-in content.
     *
     * The editor bundle is loaded as a module, so its exports are cached by
     * the browser. Importing it again is cheap and guarantees the function
     * exists even if this is the first admin page the user opened.
     */
    const reinitialise = async () => {
        if (!document.getElementById('course-editor')) return;
        try {
            const mod = await import('./course-editor');
            mod.initCourseEditor?.();
        } catch {
            window.initCourseEditor?.();
        }
    };

    document.addEventListener('click', async (e) => {
        if (busy || e.defaultPrevented || e.button !== 0 || e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return;

        const link = e.target.closest('a[href]');
        if (!link) return;

        // Leave downloads, new tabs, modals and non-admin links alone.
        if (link.target && link.target !== '_self') return;
        if (link.hasAttribute('download')) return;
        if (link.dataset.noSpa !== undefined) return;

        const url = new URL(link.href, window.location.origin);
        if (!isInternal(url)) return;
        if (url.pathname === window.location.pathname && url.hash) return;

        e.preventDefault();
        busy = true;

        setProgress('35%', true);
        try {
            const res = await fetch(url.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-SPA': '1' },
                credentials: 'same-origin',
            });

            if (!res.ok) {
                window.location.href = url.href;
                return;
            }

            const html = await res.text();
            setProgress('70%', true);

            const swapped = swap(html);
            if (!swapped) {
                window.location.href = url.href;
                return;
            }

            window.history.pushState({ spa: true }, '', url.href);
            runScripts(new DOMParser().parseFromString(html, 'text/html'));
            reinitialise();
            setProgress('100%', true);
        } catch {
            window.location.href = url.href;
            return;
        } finally {
            busy = false;
            setTimeout(() => setProgress('0%', false), 220);
        }
    });

    // The back button should restore the previous admin page the same way.
    window.addEventListener('popstate', async () => {
        if (busy) return;
        busy = true;
        setProgress('35%', true);
        try {
            const res = await fetch(window.location.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-SPA': '1' },
                credentials: 'same-origin',
            });
            if (!res.ok) {
                window.location.reload();
                return;
            }
            swap(await res.text());
            reinitialise();
            setProgress('100%', true);
        } catch {
            window.location.reload();
        } finally {
            busy = false;
            setTimeout(() => setProgress('0%', false), 220);
        }
    });
}
