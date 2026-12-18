/**
 * Client-side navigation for the public site.
 *
 * Without this, every link on the public pages reloads the whole document.
 * The server answers in about 13 milliseconds, but the browser then has to
 * download the stylesheet, the script bundle and the fonts again, wait for
 * them to parse, and only then paint — several seconds on a slow
 * connection, and the page flashes back to the top every time.
 *
 * Instead the next page is fetched in the background and only the parts of
 * the document that changed are swapped in. The stylesheet, the script
 * bundle and the fonts stay in the browser's cache, so moving between
 * pages is quick and the header does not flicker.
 *
 * The same approach the admin panel already uses, adapted for the public
 * layout: the header and the footer are kept, and the <main> block is
 * replaced.
 */

import { initReveal } from './reveal';

/**
 * Whether a link should be handled here.
 *
 * Only plain left clicks on ordinary links to this site. Anything with a
 * target, a download, a modifier key, a different host, a hash to jump to
 * on the same page, or a link to the account area is left to the browser,
 * because those all need a real page load.
 */
function isPlainInternalLink(link, event) {
    if (event.defaultPrevented) return false;
    if (event.button !== 0) return false;
    if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;

    if (link.target && link.target !== '_self') return false;
    if (link.hasAttribute('download')) return false;
    if (link.dataset.noSpa !== undefined) return false;

    // A link to the same page with a hash scrolls, it does not navigate.
    if (link.pathname === window.location.pathname && link.hash) return false;

    if (link.origin !== window.location.origin) return false;

    // The account area keeps the full page load: it has its own forms and
    // redirects that are easier to reason about when the whole document
    // is replaced.
    if (link.pathname.startsWith('/dashboard')
        || link.pathname.startsWith('/admin')
        || link.pathname.startsWith('/billing')
        || link.pathname.startsWith('/login')
        || link.pathname.startsWith('/logout')
        || link.pathname.startsWith('/password')) {
        return false;
    }

    // A POST from a form is not a navigation.
    if (link.closest('form[method="post"], form[method="POST"]')) return false;

    return true;
}

export function initPublicNavigation() {
    // The shell is loaded once per document, but a swap re-adds the
    // layout's script tags. Guard against wiring the listeners twice.
    if (window.__publicNavReady) return;
    window.__publicNavReady = true;

    const main = document.querySelector('main');
    if (!main) return;

    /** Show a thin progress bar while the next page loads. */
    const progress = document.createElement('div');
    progress.id = 'public-nav-progress';
    progress.className = 'pointer-events-none fixed left-0 top-0 z-[90] h-0.5 w-0 bg-[var(--color-gold)] transition-[width] duration-200 opacity-0';
    document.body.appendChild(progress);

    let busy = false;

    const setProgress = (width, visible) => {
        progress.style.width = width;
        progress.style.opacity = visible ? '1' : '0';
    };

    /**
     * Replace the page content with the content of the fetched page.
     *
     * The header and the footer are left alone so the site keeps its
     * frame, and only the <main> block changes. The title and the meta
     * description are copied over, because they describe the page that was
     * just loaded.
     */
    const swap = (html) => {
        const doc = new DOMParser().parseFromString(html, 'text/html');

        const nextMain = doc.querySelector('main');
        if (!nextMain) return false;

        // The new content has to be moved into the live document before it
        // can be initialised.
        main.innerHTML = nextMain.innerHTML;

        document.title = doc.title;

        const description = doc.querySelector('meta[name="description"]');
        if (description) {
            let live = document.querySelector('meta[name="description"]');
            if (!live) {
                live = document.createElement('meta');
                live.setAttribute('name', 'description');
                document.head.appendChild(live);
            }
            live.setAttribute('content', description.getAttribute('content') || '');
        }

        const canonical = doc.querySelector('link[rel="canonical"]');
        if (canonical) {
            let live = document.querySelector('link[rel="canonical"]');
            if (!live) {
                live = document.createElement('link');
                live.setAttribute('rel', 'canonical');
                document.head.appendChild(live);
            }
            live.setAttribute('href', canonical.getAttribute('href') || '');
        }

        window.scrollTo({ top: 0, behavior: 'instant' });

        return true;
    };

    /**
     * Bring the new content to life.
     *
     * Alpine walks the document once when it starts. Content that arrives
     * later has to be told about the Alpine directives inside it, and the
     * scroll reveal has to be set up again for the new elements.
     */
    const reinitialise = () => {
        // Alpine.initialise() walks the document and starts the directives
        // on the elements that do not have them yet. It is safe to call on
        // content that was already initialised.
        try {
            window.Alpine?.initTree?.(main);
        } catch {
            // A page without Alpine components needs nothing here.
        }

        initReveal(main);
    };

    /** Load a page and show it. */
    const navigate = async (url, { push = true } = {}) => {
        if (busy) return;

        busy = true;
        setProgress('30%', true);

        try {
            const res = await fetch(url.href, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-SPA': '1' },
                credentials: 'same-origin',
            });

            // Anything that is not a normal page — a redirect to the login
            // page, a server error — is left to the browser, which handles
            // it the way it always has.
            if (!res.ok || res.redirected) {
                window.location.href = url.href;
                return;
            }

            const html = await res.text();
            setProgress('70%', true);

            if (!swap(html)) {
                window.location.href = url.href;
                return;
            }

            if (push) {
                window.history.pushState({ spa: true }, '', url.href);
            }

            reinitialise();
            setProgress('100%', true);
        } catch {
            window.location.href = url.href;
        } finally {
            busy = false;
            setTimeout(() => setProgress('0%', false), 220);
        }
    };

    document.addEventListener('click', (event) => {
        const link = event.target.closest('a[href]');
        if (!link) return;
        if (!isPlainInternalLink(link, event)) return;

        event.preventDefault();
        navigate(new URL(link.href, window.location.origin));
    });

    // The back button restores the previous page the same way.
    window.addEventListener('popstate', () => {
        if (busy) return;
        navigate(new URL(window.location.href), { push: false });
    });

    initReveal(main);
}
