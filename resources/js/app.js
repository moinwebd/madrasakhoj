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

    // Branding image preview (rep logo / cover upload): picking a
    // file shows it in the preview box before upload. No file (or
    // JS off) leaves the server-rendered preview untouched, and the
    // form still works — the uploaded image shows after reload.
    document.querySelectorAll('input[type="file"][data-preview-for]').forEach((input) => {
        input.addEventListener('change', () => {
            const key = input.dataset.previewFor;
            const img = document.querySelector(`[data-preview-img="${key}"]`);
            const empty = document.querySelector(`[data-preview-empty="${key}"]`);
            const file = input.files && input.files[0];
            if (!file || !img) return;
            const reader = new FileReader();
            reader.onload = (event) => {
                img.src = event.target.result;
                img.classList.remove('hidden');
                if (empty) empty.classList.add('hidden');
            };
            reader.readAsDataURL(file);
        });
    });
});

// Job description editor (Moin, 10 Dec 2026): hand-rolled
// contenteditable toolbar — bold / italic / underline / bullet list /
// numbered list / link only. No image button, no image upload, no
// image paste: pasted HTML is stripped to the same allowlist the
// server enforces (HtmlSanitizer), images are dropped on paste and on
// submit, and file drops are blocked. The textarea stays the submitted
// field and stays visible when JS is off; with JS the editor takes
// over and copies its HTML into the textarea on submit.
document.addEventListener('DOMContentLoaded', () => {
    const editorWrap = document.querySelector('[data-job-editor], [data-blog-editor]');
    const textarea = document.querySelector('[data-editor-textarea]');
    if (!editorWrap || !textarea) {
        return;
    }
    const editor = editorWrap.querySelector('[data-editor-body]');
    const form = textarea.closest('form');
    if (!editor || !form) {
        return;
    }

    const ALLOWED_TAGS = new Set(['B', 'STRONG', 'I', 'EM', 'U', 'UL', 'OL', 'LI', 'P', 'BR', 'A', 'H2', 'H3', 'BLOCKQUOTE']);
    const REMOVE_ENTIRELY = new Set([
        'SCRIPT', 'STYLE', 'IFRAME', 'OBJECT', 'EMBED', 'FORM', 'INPUT',
        'BUTTON', 'IMG', 'VIDEO', 'AUDIO', 'SVG', 'MATH', 'LINK', 'META',
        'TITLE', 'NOSCRIPT', 'TEMPLATE', 'SELECT', 'TEXTAREA', 'CANVAS',
        'FRAME', 'FRAMESET',
    ]);

    // Strip a fragment to the allowlist (same rules as the server):
    // dangerous tags go entirely, unknown tags are unwrapped so their
    // text survives, divs become paragraphs, and only a safe href
    // survives on links.
    const cleanFragment = (root) => {
        root.querySelectorAll('*').forEach((el) => {
            if (REMOVE_ENTIRELY.has(el.tagName)) {
                el.remove();
                return;
            }
            let node = el;
            if (node.tagName === 'DIV') {
                const p = document.createElement('p');
                p.replaceChildren(...node.childNodes);
                node.replaceWith(p);
                node = p;
            }
            if (!ALLOWED_TAGS.has(node.tagName)) {
                node.replaceWith(...node.childNodes);
                return;
            }
            [...node.attributes].forEach((attr) => {
                if (node.tagName === 'A' && attr.name === 'href') {
                    if (/^\s*(javascript|data|vbscript):/i.test(attr.value)) {
                        node.removeAttribute('href');
                    }
                } else {
                    node.removeAttribute(attr.name);
                }
            });
        });
        return root.innerHTML;
    };

    // Seed the editor from the textarea: stored HTML (edit, or a
    // validation error round-trip) as-is; plain text escaped with
    // <br> for its line breaks.
    const raw = textarea.value;
    if (/<(b|strong|i|em|u|ul|ol|li|p|br|a|h2|h3|blockquote)(\s|\/?>)/i.test(raw)) {
        editor.innerHTML = raw;
    } else {
        const tmp = document.createElement('div');
        tmp.textContent = raw;
        editor.innerHTML = tmp.innerHTML.replace(/\n/g, '<br>');
    }

    editorWrap.hidden = false;
    textarea.classList.add('hidden');

    // Toolbar: execCommand for the six commands; the link button asks
    // for a URL and refuses javascript:/data: schemes.
    editorWrap.querySelectorAll('[data-editor-command]').forEach((button) => {
        button.addEventListener('click', () => {
            const command = button.dataset.editorCommand;
            editor.focus();
            if (command === 'createLink') {
                const url = window.prompt(button.dataset.editorLinkPrompt || '', 'https://');
                if (!url) {
                    return;
                }
                if (/^\s*(javascript|data|vbscript):/i.test(url)) {
                    return;
                }
                document.execCommand('createLink', false, url.trim());
            } else if (command.startsWith('format:')) {
                document.execCommand('formatBlock', false, command.slice(7));
            } else {
                document.execCommand(command, false, null);
            }
            updatePressedStates();
        });
    });

    const updatePressedStates = () => {
        editorWrap.querySelectorAll('[data-editor-command]').forEach((button) => {
            if (button.dataset.editorCommand === 'createLink') {
                return;
            }
            try {
                button.setAttribute('aria-pressed', String(document.queryCommandState(button.dataset.editorCommand)));
            } catch {
                // Command state unsupported — the button still works.
            }
        });
    };
    editor.addEventListener('keyup', updatePressedStates);
    editor.addEventListener('click', updatePressedStates);

    // Paste: keep plain text, or HTML stripped to the allowlist —
    // images (and scripts, iframes, on* attributes) never make it in.
    editor.addEventListener('paste', (event) => {
        event.preventDefault();
        const clipboard = event.clipboardData;
        if (!clipboard) {
            return;
        }
        const html = clipboard.getData('text/html');
        if (html) {
            const tmp = document.createElement('div');
            tmp.innerHTML = html;
            document.execCommand('insertHTML', false, cleanFragment(tmp));
        } else {
            document.execCommand('insertText', false, clipboard.getData('text/plain'));
        }
    });

    // Block file drops (e.g. dragging an image into the editor).
    editor.addEventListener('drop', (event) => {
        if (event.dataTransfer?.files?.length) {
            event.preventDefault();
        }
    });

    // On submit the editor HTML (cleaned once more) becomes the
    // textarea value — the server sanitizes again before saving.
    form.addEventListener('submit', () => {
        const tmp = document.createElement('div');
        tmp.innerHTML = editor.innerHTML;
        textarea.value = cleanFragment(tmp);
    });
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
import './cascade';
