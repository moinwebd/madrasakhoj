import './bootstrap';
import './map';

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
