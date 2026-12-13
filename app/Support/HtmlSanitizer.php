<?php

namespace App\Support;

/**
 * Strict HTML sanitizer for the job description editor (Moin, 10 Dec 2026).
 *
 * Only a small allowlist survives: b, strong, i, em, u, ul, ol, li, p,
 * br and a (href only). Everything else is stripped: script / img /
 * iframe / style and friends are removed entirely (with their content),
 * unknown tags are unwrapped so their text survives, and every on*
 * attribute is dropped. Links may only use http, https, mailto or a
 * relative URL — javascript: and friends lose their href.
 *
 * Plain-text descriptions (no allowed tags) are rendered escaped with
 * line breaks kept, so old descriptions keep rendering correctly.
 */
class HtmlSanitizer
{
    /** Tags that survive sanitizing. */
    public const ALLOWED_TAGS = ['b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li', 'p', 'br', 'a', 'h2', 'h3', 'blockquote'];

    /**
     * Tags removed entirely, content included — unwrapping one of these
     * would leak script source or an image into the page.
     */
    private const REMOVE_ENTIRELY = [
        'script', 'style', 'iframe', 'object', 'embed', 'form', 'input',
        'button', 'img', 'video', 'audio', 'svg', 'math', 'link', 'meta',
        'title', 'head', 'body', 'html', 'noscript', 'template', 'select',
        'textarea', 'canvas', 'frame', 'frameset',
    ];

    /** Strip every disallowed tag / attribute from an HTML fragment. */
    public static function sanitize(?string $html): string
    {
        if ($html === null || trim($html) === '') {
            return '';
        }

        // No tag-like content at all (a bare "<" in "৫ < ১০", "&", …):
        // plain text — return it untouched so a DOM round-trip can
        // never entity-encode it into something that double-escapes
        // on render.
        if (! preg_match('/<[a-zA-Z\/!]/', $html)) {
            return trim($html);
        }

        $dom = new \DOMDocument();
        libxml_use_internal_errors(true);
        $dom->loadHTML(
            '<?xml encoding="utf-8" ?><div>'.$html.'</div>',
            LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD
        );
        libxml_clear_errors();

        $wrapper = $dom->getElementsByTagName('div')->item(0);
        if ($wrapper === null) {
            return '';
        }

        // getElementsByTagName is live — snapshot before mutating.
        $nodes = iterator_to_array($wrapper->getElementsByTagName('*'));

        foreach ($nodes as $node) {
            $tag = strtolower($node->tagName);

            if (in_array($tag, self::REMOVE_ENTIRELY, true)) {
                $node->parentNode?->removeChild($node);
                continue;
            }

            if ($tag === 'div') {
                // The editor makes paragraphs as <div> on Enter — keep
                // the break by turning it into a <p>.
                $node = self::renameElement($node, 'p');
                $tag = 'p';
            }

            if (! in_array($tag, self::ALLOWED_TAGS, true)) {
                // Unknown tag: drop the tag, keep its text / children.
                self::unwrapElement($node);
                continue;
            }

            self::cleanAttributes($node, $tag);
        }

        $out = '';
        foreach ($wrapper->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return trim($out);
    }

    /**
     * HTML ready to print with {!! !!} on the public job page. Plain
     * text (no allowed tags after sanitizing) is escaped and keeps its
     * line breaks, so descriptions saved before the editor existed
     * render exactly as they did.
     */
    public static function renderDescription(?string $text): string
    {
        if ($text === null || trim($text) === '') {
            return '';
        }

        $clean = self::sanitize($text);

        if (! preg_match('/<(b|strong|i|em|u|ul|ol|li|p|br|a)(\s|\/?>)/i', $clean)) {
            // Stored text may hold entities from an earlier DOM pass
            // ("৫ &lt; ১০"): decode back to literal characters first,
            // then escape — otherwise the "<" would double-escape.
            return nl2br(e(html_entity_decode($text, ENT_QUOTES, 'UTF-8')), false);
        }

        return $clean;
    }

    /** Plain text for JSON-LD / meta: sanitized, then tags stripped. */
    public static function plainText(?string $html): string
    {
        return trim(strip_tags(self::sanitize($html)));
    }

    /** Keep only href on <a>; drop everything else (incl. all on*). */
    protected static function cleanAttributes(\DOMElement $node, string $tag): void
    {
        $href = null;

        if ($tag === 'a') {
            $href = $node->getAttribute('href');
        }

        foreach (iterator_to_array($node->attributes) as $attr) {
            $node->removeAttribute($attr->name);
        }

        if ($tag === 'a' && $href !== '' && self::isSafeHref($href)) {
            // Store the cleaned href (control characters stripped),
            // never the raw value the browser would reinterpret.
            $href = self::cleanHref($href);

            $node->setAttribute('href', $href);

            if (preg_match('#^https?://#i', $href)) {
                $node->setAttribute('rel', 'noopener noreferrer');
                $node->setAttribute('target', '_blank');
            }
        }
    }

    /**
     * Strip every ASCII control character (incl. tab, newline, CR
     * and space) from a href. Browsers strip these before parsing
     * a URL, so `java<TAB>script:` still runs as javascript: —
     * the scheme check below must see the same cleaned value the
     * browser will.
     */
    protected static function cleanHref(string $href): string
    {
        return preg_replace('/[\x00-\x20]/', '', $href) ?? '';
    }

    /**
     * Safe href: http / https / mailto, or a relative URL. Any other
     * scheme (javascript:, data:, vbscript: …) is rejected.
     */
    protected static function isSafeHref(string $href): bool
    {
        $href = trim(self::cleanHref($href));

        if ($href === '' || str_starts_with($href, '#') || str_starts_with($href, '/')) {
            return true;
        }

        if (preg_match('#^([a-z][a-z0-9+.-]*):#i', $href, $m)) {
            return in_array(strtolower($m[1]), ['http', 'https', 'mailto'], true);
        }

        return true;
    }

    /** Replace an element with its children (tag gone, content kept). */
    protected static function unwrapElement(\DOMElement $node): void
    {
        $parent = $node->parentNode;

        if ($parent === null) {
            return;
        }

        while ($node->firstChild !== null) {
            $parent->insertBefore($node->firstChild, $node);
        }

        $parent->removeChild($node);
    }

    /** Rename an element (used for div → p), keeping children. */
    protected static function renameElement(\DOMElement $node, string $newTag): \DOMElement
    {
        $replacement = $node->ownerDocument->createElement($newTag);

        while ($node->firstChild !== null) {
            $replacement->appendChild($node->firstChild);
        }

        $node->parentNode?->replaceChild($replacement, $node);

        return $replacement;
    }
}
