<?php

namespace App\Services;

use App\Support\StyleAttributeSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizer as SymfonyHtmlSanitizer;
use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;

/**
 * Cleans HTML from the rich text editor (templates, letters) with an allow list.
 *
 * Built on symfony/html-sanitizer: only the listed elements and attributes survive, links may only
 * use http, https, mailto and tel, images only https and data URIs, `style` is reduced to formatting
 * properties and every link gets rel="noopener noreferrer". Everything else is removed; the text of
 * harmless wrapper elements is kept; unknown elements and script, style, iframe, ... are dropped with their content.
 */
class HtmlSanitizer
{
    /** Elements that are removed together with their content. */
    private const DROPPED_ELEMENTS = [
        'script', 'style', 'iframe', 'object', 'embed', 'applet', 'form', 'input', 'textarea', 'select',
        'button', 'link', 'meta', 'base', 'svg', 'math', 'template', 'noscript', 'title', 'head',
    ];

    /** Harmless wrappers (e.g. from pasted Word/Docs text): the tag goes, its content stays. */
    private const UNWRAPPED_ELEMENTS = [
        'font', 'center', 'strike', 's', 'del', 'ins', 'mark', 'small', 'big', 'code', 'pre', 'tt', 'kbd', 'samp',
        'section', 'article', 'header', 'footer', 'nav', 'main', 'aside', 'figure', 'figcaption', 'label',
        'abbr', 'cite', 'q', 'address', 'caption', 'colgroup', 'col', 'dl', 'dt', 'dd', 'time', 'details', 'summary',
    ];

    private static ?SymfonyHtmlSanitizer $sanitizer = null;

    public static function sanitize(?string $html): string
    {
        if ($html === null || $html === '') {
            return '';
        }

        return trim((self::$sanitizer ??= new SymfonyHtmlSanitizer(self::config()))->sanitize($html));
    }

    private static function config(): HtmlSanitizerConfig
    {
        $config = (new HtmlSanitizerConfig)
            ->allowLinkSchemes(['http', 'https', 'mailto', 'tel'])
            ->allowMediaSchemes(['https', 'data'])
            ->allowRelativeLinks(false)
            ->allowRelativeMedias(false)
            ->withMaxInputLength(1_000_000)
            ->withAttributeSanitizer(new StyleAttributeSanitizer)
            ->forceAttribute('a', 'rel', 'noopener noreferrer');

        $global = ['class', 'style', 'title', 'dir', 'lang'];

        foreach (['p', 'br', 'b', 'strong', 'i', 'em', 'u', 'ul', 'ol', 'li', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6',
            'span', 'div', 'blockquote', 'hr', 'sub', 'sup', 'tr', 'thead', 'tbody', 'tfoot'] as $element) {
            $config = $config->allowElement($element, $global);
        }

        foreach (self::UNWRAPPED_ELEMENTS as $element) {
            $config = $config->blockElement($element);
        }

        foreach (self::DROPPED_ELEMENTS as $element) {
            $config = $config->dropElement($element);
        }

        return $config
            ->allowElement('a', [...$global, 'href'])
            ->allowElement('img', [...$global, 'src', 'alt', 'width', 'height'])
            ->allowElement('td', [...$global, 'colspan', 'rowspan', 'align', 'valign'])
            ->allowElement('th', [...$global, 'colspan', 'rowspan', 'align', 'valign'])
            ->allowElement('table', [...$global, 'border', 'cellpadding', 'cellspacing', 'width']);
    }
}
