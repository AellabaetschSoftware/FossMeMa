<?php

namespace App\Services;

class HtmlSanitizer
{
    /**
     * Erlaubte HTML-Tags fuer den WYSIWYG-Editor.
     */
    private const ALLOWED_TAGS = [
        'p', 'br', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li',
        'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
        'a', 'span', 'div', 'blockquote', 'hr',
        'table', 'tr', 'td', 'th', 'thead', 'tbody', 'tfoot',
        'sub', 'sup', 'img',
    ];

    /**
     * Erlaubte Attribute pro Tag (oder '*' fuer alle Tags).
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
     * Gefaehrliche URI-Schemes die in href/src blockiert werden.
     */
    private const DANGEROUS_SCHEMES = [
        'javascript:', 'vbscript:', 'data:text/html',
    ];

    /**
     * HTML-Inhalt bereinigen und nur sichere Tags/Attribute behalten.
     */
    public static function sanitize(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        // Entferne komplett: script, iframe, object, embed, form, input, textarea, select, button, link, meta, base, applet, svg, math
        $html = preg_replace('/<\s*(script|iframe|object|embed|form|input|textarea|select|button|link|meta|base|applet|svg|math)\b[^>]*>.*?<\s*\/\s*\1\s*>/is', '', $html);
        // Auch selbstschliessende Varianten entfernen
        $html = preg_replace('/<\s*(script|iframe|object|embed|form|input|textarea|select|button|link|meta|base|applet|svg|math)\b[^>]*\/?>/is', '', $html);

        // DOMDocument verwenden fuer saubere Attribut-Filterung
        $dom = new \DOMDocument('1.0', 'UTF-8');
        libxml_use_internal_errors(true);

        // HTML in DOMDocument laden (mit UTF-8 Encoding)
        $wrappedHtml = '<!DOCTYPE html><html><head><meta charset="UTF-8"></head><body>'.$html.'</body></html>';
        $dom->loadHTML($wrappedHtml, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD | LIBXML_NOERROR);
        libxml_clear_errors();

        $body = $dom->getElementsByTagName('body')->item(0);
        if (! $body) {
            return '';
        }

        self::sanitizeNode($body);

        // Body-Inhalt als HTML zurueckgeben
        $result = '';
        foreach ($body->childNodes as $child) {
            $result .= $dom->saveHTML($child);
        }

        return trim($result);
    }

    /**
     * DOM-Knoten rekursiv bereinigen.
     */
    private static function sanitizeNode(\DOMNode $node): void
    {
        $toRemove = [];

        foreach ($node->childNodes as $child) {
            if ($child instanceof \DOMElement) {
                $tagName = strtolower($child->tagName);

                if (! in_array($tagName, self::ALLOWED_TAGS, true)) {
                    // Tag entfernen, aber Kinder behalten (Text-Inhalt retten)
                    $toRemove[] = $child;

                    continue;
                }

                // Attribute filtern
                self::sanitizeAttributes($child, $tagName);

                // Kinder rekursiv bereinigen
                self::sanitizeNode($child);
            } elseif ($child instanceof \DOMComment) {
                // HTML-Kommentare entfernen
                $toRemove[] = $child;
            }
        }

        // Entfernte Elemente verarbeiten (Kinder zum Parent verschieben)
        foreach ($toRemove as $element) {
            if ($element instanceof \DOMElement) {
                // Kinder des entfernten Elements vor dem Element einfuegen
                while ($element->firstChild) {
                    $node->insertBefore($element->firstChild, $element);
                }
            }
            $node->removeChild($element);
        }
    }

    /**
     * Nur erlaubte Attribute behalten und gefaehrliche URIs blockieren.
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

            // Alle on*-Event-Handler entfernen
            if (str_starts_with($attrName, 'on')) {
                $toRemove[] = $attr->name;

                continue;
            }

            // Nicht erlaubte Attribute entfernen
            if (! in_array($attrName, $allowedAttrs, true)) {
                $toRemove[] = $attr->name;

                continue;
            }

            // URI-Attribute auf gefaehrliche Schemes pruefen
            if (in_array($attrName, ['href', 'src', 'action'], true)) {
                $value = strtolower(trim($attr->value));
                foreach (self::DANGEROUS_SCHEMES as $scheme) {
                    if (str_starts_with($value, $scheme)) {
                        $toRemove[] = $attr->name;

                        break;
                    }
                }
            }

            // style-Attribute auf expression() und url(javascript:) pruefen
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
