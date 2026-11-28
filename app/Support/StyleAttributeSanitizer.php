<?php

namespace App\Support;

use Symfony\Component\HtmlSanitizer\HtmlSanitizerConfig;
use Symfony\Component\HtmlSanitizer\Visitor\AttributeSanitizer\AttributeSanitizerInterface;

/**
 * Cleans the `style` attribute of user HTML (letters, templates): only formatting properties with
 * plain values survive. Positioning (overlays), `url(...)` (tracking, remote loading) and anything
 * script-like is dropped.
 */
class StyleAttributeSanitizer implements AttributeSanitizerInterface
{
    private const ALLOWED_PROPERTIES = [
        'color', 'background-color', 'font-weight', 'font-style', 'font-size', 'font-family',
        'text-align', 'text-decoration', 'text-indent', 'line-height', 'vertical-align', 'list-style-type',
        'margin', 'margin-top', 'margin-right', 'margin-bottom', 'margin-left',
        'padding', 'padding-top', 'padding-right', 'padding-bottom', 'padding-left',
        'border', 'border-top', 'border-right', 'border-bottom', 'border-left',
        'border-color', 'border-style', 'border-width', 'border-collapse',
        'width', 'height',
    ];

    public function getSupportedElements(): ?array
    {
        return null;
    }

    public function getSupportedAttributes(): ?array
    {
        return ['style'];
    }

    public function sanitizeAttribute(string $element, string $attribute, string $value, HtmlSanitizerConfig $config): ?string
    {
        $kept = [];

        foreach (explode(';', $value) as $declaration) {
            if (! str_contains($declaration, ':')) {
                continue;
            }

            [$property, $propertyValue] = array_map('trim', explode(':', $declaration, 2));
            $property = strtolower($property);

            if (in_array($property, self::ALLOWED_PROPERTIES, true) && $this->isPlainValue($propertyValue)) {
                $kept[] = $property.': '.$propertyValue;
            }
        }

        return $kept === [] ? null : implode('; ', $kept);
    }

    /**
     * Letters, digits, colors, units and quotes for font names; calls only for rgb()/rgba()/hsl().
     */
    private function isPlainValue(string $value): bool
    {
        if ($value === '' || ! preg_match('/^[A-Za-z0-9#%.,\s\'"()\-+]+$/', $value)) {
            return false;
        }

        // Every "(" must belong to a color function (blocks url(), expression(), calc() tricks, var() and so on)
        return ! preg_match('/(?<!rgb)(?<!rgba)(?<!hsl)(?<!hsla)\(/i', $value);
    }
}
