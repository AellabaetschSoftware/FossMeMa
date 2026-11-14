<?php

namespace App\Services;

class HtmlSanitizer
{
    /**
     * Allowed HTML tags for the WYSIWYG editor.
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'span', 'div', 'blockquote', 'hr',
        'table', 'tr', 'td', 'th', 'thead', 'tbody', 'tfoot',
        'sub', 'sup', 'img',
    ];

    /**
     * Allowed attributes per tag (or '*' for all tags).
     */
    private const ALLOWED_ATTRIBUTES = [
        '*' => ['class', 'style', 'id', 'title', 'dir', 'lang'],
        'a' => ['href', 'target', 'rel'],
        'img' => ['src', 'alt', 'width', 'height'],
        'td' => ['colspan', 'rowspan', 'align', 'valign'],
        'th' => ['colspan', 'rowspan', 'align', 'valign'],
        'table' => ['border', 'cellpadding', 'cellspacing', 'width'],
    ];

    /**
     * Dangerous URI schemes that are blocked in href/src.
     */
    private const DANGEROUS_SCHEMES = [
        'javascript:', 'vbscript:', 'data:text/html',
    ];

    /**
     * Sanitize HTML content and keep only safe tags/attributes.
     */
    public static function sanitize(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        // Remove completely: script, iframe, object, embed, form, input, textarea, select, button, link, meta, base, applet, svg, math
        $html = preg_replace('/<\s*(script|iframe|object|embed|form|input|textarea|select|button|link|meta|base|applet|svg|math)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html);
        // Also remove self-closing variants
        $html = preg_replace('/<\s*(script|iframe|object|embed|form|input|textarea|select|button|link|meta|base|applet|svg|math)\b[^>]*\/?>/is', '', $html);

        // Use DOMDocument for clean attribute filtering
        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);

        // Load HTML into DOMDocument (with UTF-8 encoding)
        $wrappedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>';
        $dom->loadHTML($wrappedHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);
        libxml_clear_errors();

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        self::sanitizeNode($body);

        // Return the body content as HTML
        $result = '';
        foreach ($body->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        return trim($result);
    }

    /**
     * Sanitize DOM nodes recursively.
     */
    private static function sanitizeNode(\DOMNode $node): void
    {
        $toRemove = [];

        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $tagName = strtolower($child->tagName);

                if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
                    // Remove the tag but keep its children (preserve text content)
                    $toRemove[] = $child;

                    continue;
                }

                // Filter attributes
                self::sanitizeAttributes($child, $tagName);

                // Sanitize children recursively
                self::sanitizeNode($child);
            } elseif ($child instanceof \DOMComment) {
                // Remove HTML comments
                $toRemove[] = $child;
            }
        }

        // Process removed elements (move children to the parent)
        foreach ($toRemove as $element) {
            if ($element instanceof \DOMElement) {
                // Insert the removed element's children before the element
                while ($element->firstChild) {
                    $node->insertBefore($element->firstChild, $element);
                }
            }
            $node->removeChild($element);
        }
    }

    /**
     * Keep only allowed attributes and block dangerous URIs.
     */
    private static function sanitizeAttributes(\DOMElement $element, string $tagName): void
    {
        $allowedGlobal = self::ALLOWED_ATTRIBUTES['*'] ?? [];
        $allowedForTag = self::ALLOWED_ATTRIBUTES[$tagName] ?? [];
        $allowedAttrs = array_merge($allowedGlobal, $allowedForTag);

        $toRemove = [];

        /** @var \DOMAttr $attr */
        foreach ($element->attributes as $attr) {
            $attrName = strtolower($attr->name);

            // Remove all on* event handlers
            if (str_starts_with($attrName, 'on')) {
                $toRemove[] = $attr->name;

                continue;
            }

            // Remove disallowed attributes
            if (! in_array($attrName, $allowedAttrs, true)) {
                $toRemove[] = $attr->name;

                continue;
            }

            // Check URI attributes for dangerous schemes
            if (in_array($attrName, ['href', 'src', 'action'], true)) {
                $value = strtolower(trim($attr->value));
                foreach (self::DANGEROUS_SCHEMES as $scheme) {
                    if (str_starts_with($value, $scheme)) {
                        $toRemove[] = $attr->name;

                        break;
                    }
                }
            }

            // Check the style attribute for expression() and url(javascript:)
            if ($attrName === 'style') {
                $styleValue = strtolower($attr->value);
                if (preg_match('/expression\s*\(|javascript\s*:|vbscript\s*:/i', $styleValue)) {
                    $toRemove[] = $attr->name;
                }
            }
        }

        foreach ($toRemove as $attrName) {
            $element->removeAttribute($attrName);
        }
    }
}
