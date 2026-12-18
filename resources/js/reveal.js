/**
 * The scroll reveal.
 *
 * Any element with the "reveal" class fades up when it scrolls into view.
 * The observer is set up here so that both the first page and any page that
 * arrives later through the client-side navigation can use it.
 */

/**
 * Start the reveal for the elements inside a root that are not showing yet.
 *
 * The ":not(.is-visible)" filter means it is safe to call again after a
 * swap: the elements that have already appeared are left alone.
 */
export function initReveal(root = document) {
    const els = root.querySelectorAll('.reveal:not(.is-visible)');
    if (!els.length) return;

    const obs = new IntersectionObserver((entries) => {
        entries.forEach((entry) => {
            if (entry.isIntersecting) {
                entry.target.classList.add('is-visible');
                obs.unobserve(entry.target);
            }
        });
    }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

    els.forEach((el) => obs.observe(el));
}
