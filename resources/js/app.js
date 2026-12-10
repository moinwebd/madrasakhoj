import './bootstrap';
import './map';

// Mobile navigation toggle (header hamburger). Vanilla JS, bundled here
// because the CSP blocks inline scripts. The panel stays usable without
// JavaScript only on desktop (lg:flex nav); on mobile the button is the
// only way in, so this runs on DOMContentLoaded and on every page.
document.addEventListener('DOMContentLoaded', () => {
    const navToggle = document.querySelector('[data-nav-toggle]');
    const mobileNav = document.querySelector('[data-mobile-nav]');
    if (navToggle && mobileNav) {
        navToggle.addEventListener('click', () => {
            const isHidden = mobileNav.classList.toggle('hidden');
            navToggle.setAttribute('aria-expanded', String(!isHidden));
        });
    }

    // Listing filters: "more filters" toggle on mobile. The extra
    // filters are always visible on md+ via CSS (.filter-more); this
    // button only matters below that breakpoint.
    const filterToggle = document.querySelector('[data-filter-toggle]');
    const filterMore = document.querySelector('[data-filter-more]');
    if (filterToggle && filterMore) {
        filterToggle.addEventListener('click', () => {
            const isOpen = filterMore.classList.toggle('is-open');
            filterToggle.setAttribute('aria-expanded', String(isOpen));
        });
    }
});

// PWA: register the service worker (only in browsers that support it).
// The worker lives at /sw.js so its scope is the whole site. Registration
// is in the bundled JS (not inline) because the CSP is script-src 'self'.
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => {
        navigator.serviceWorker.register('/sw.js').catch(() => {
            // Offline support is a progressive enhancement; if registration
            // fails the site still works as a normal website.
        });
    });
}
