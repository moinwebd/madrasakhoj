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

    // Admin sidebar: off-canvas on mobile (lg and up it is always
    // visible via CSS). The overlay and the close button shut it.
    const adminSidebar = document.querySelector('[data-admin-sidebar]');
    const adminSidebarToggle = document.querySelector('[data-admin-sidebar-toggle]');
    const adminSidebarClose = document.querySelector('[data-admin-sidebar-close]');
    const adminOverlay = document.querySelector('[data-admin-overlay]');
    const setAdminSidebar = (open) => {
        if (!adminSidebar) return;
        adminSidebar.classList.toggle('is-open', open);
        if (adminOverlay) adminOverlay.classList.toggle('hidden', !open);
        if (adminSidebarToggle) adminSidebarToggle.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
    };
    if (adminSidebarToggle) {
        adminSidebarToggle.addEventListener('click', () => {
            setAdminSidebar(!adminSidebar.classList.contains('is-open'));
        });
    }
    if (adminSidebarClose) adminSidebarClose.addEventListener('click', () => setAdminSidebar(false));
    if (adminOverlay) adminOverlay.addEventListener('click', () => setAdminSidebar(false));

    // Delete confirmations: any form with data-confirm asks once
    // before submitting. Bundled here (not inline) because the CSP
    // blocks inline event handlers.
    document.querySelectorAll('form[data-confirm]').forEach((form) => {
        form.addEventListener('submit', (event) => {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // Representative sidebar: off-canvas drawer on mobile (lg and up
    // it is always visible via CSS). Same pattern as the admin
    // sidebar — the drawer is translated off-canvas with Tailwind
    // utilities, so this only toggles those two classes.
    const repSidebar = document.querySelector('[data-rep-sidebar]');
    const repSidebarToggle = document.querySelector('[data-rep-sidebar-toggle]');
    const repSidebarClose = document.querySelector('[data-rep-sidebar-close]');
    const repOverlay = document.querySelector('[data-rep-overlay]');
    const setRepSidebar = (open) => {
        if (!repSidebar) return;
        repSidebar.classList.toggle('-translate-x-full', !open);
        repSidebar.classList.toggle('translate-x-0', open);
        if (repOverlay) repOverlay.classList.toggle('hidden', !open);
        if (repSidebarToggle) repSidebarToggle.setAttribute('aria-expanded', String(open));
        document.body.style.overflow = open ? 'hidden' : '';
    };
    if (repSidebarToggle) {
        repSidebarToggle.addEventListener('click', () => {
            setRepSidebar(repSidebar.classList.contains('-translate-x-full'));
        });
    }
    if (repSidebarClose) repSidebarClose.addEventListener('click', () => setRepSidebar(false));
    if (repOverlay) repOverlay.addEventListener('click', () => setRepSidebar(false));

    // Password show/hide toggles (eye icon, Moin 10 Dec 2026 — every
    // password field). Each toggle button sits inside a `relative`
    // wrapper next to its input (see partials/password-toggle). The
    // button swaps the input type password <-> text and swaps the
    // eye / eye-off icon, updating aria-pressed and the aria-label
    // from its data-show-label / data-hide-label strings.
    document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
        toggle.addEventListener('click', () => {
            const input = toggle.closest('.relative')?.querySelector('input');
            if (!input) {
                return;
            }
            const isVisible = input.type === 'text';
            input.type = isVisible ? 'password' : 'text';
            toggle.setAttribute('aria-pressed', String(!isVisible));
            const label = isVisible ? toggle.dataset.showLabel : toggle.dataset.hideLabel;
            toggle.setAttribute('aria-label', label);
            toggle.setAttribute('title', label);
            toggle.querySelector('[data-password-icon-show]')?.classList.toggle('hidden', !isVisible);
            toggle.querySelector('[data-password-icon-hide]')?.classList.toggle('hidden', isVisible);
        });
    });

    // Admin profile menu in the top header.
    const adminMenuToggle = document.querySelector('[data-admin-menu-toggle]');
    const adminMenu = document.querySelector('[data-admin-menu]');
    if (adminMenuToggle && adminMenu) {
        adminMenuToggle.addEventListener('click', (event) => {
            event.stopPropagation();
            const isHidden = adminMenu.classList.toggle('hidden');
            adminMenuToggle.setAttribute('aria-expanded', String(!isHidden));
        });
        document.addEventListener('click', (event) => {
            if (!adminMenu.classList.contains('hidden') && !adminMenu.contains(event.target)) {
                adminMenu.classList.add('hidden');
                adminMenuToggle.setAttribute('aria-expanded', 'false');
            }
        });
        document.addEventListener('keydown', (event) => {
            if (event.key === 'Escape') {
                adminMenu.classList.add('hidden');
                adminMenuToggle.setAttribute('aria-expanded', 'false');
                setAdminSidebar(false);
            }
        });
    }
});

// Scroll reveal: elements with [data-reveal] fade/slide in once when
// they enter the viewport, staggered by their inline transition-delay.
// .reveal-ready is added to <html> first, so nothing is ever hidden
// when JavaScript is off or this code fails to run.
document.addEventListener('DOMContentLoaded', () => {
    const revealEls = document.querySelectorAll('[data-reveal]');
    if (revealEls.length === 0) {
        return;
    }
    document.documentElement.classList.add('reveal-ready');
    if (!('IntersectionObserver' in window)) {
        revealEls.forEach((el) => el.classList.add('is-visible'));
        return;
    }
    const io = new IntersectionObserver(
        (entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        },
        { threshold: 0.1 },
    );
    revealEls.forEach((el) => io.observe(el));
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
