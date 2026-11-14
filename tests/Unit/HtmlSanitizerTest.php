<?php

namespace Tests\Unit;

use App\Services\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class HtmlSanitizerTest extends TestCase
{
    private HtmlSanitizer $sanitizer;

    protected function setUp(): void
    {
        parent::setUp();

        $this->sanitizer = new HtmlSanitizer;
    }

    public function test_harmless_formatting_is_kept(): void
    {
        $html = '<p>Hallo <strong>Welt</strong>, <em>schoen</em> dass du da bist.</p><ul><li>Eins</li></ul>';

        $this->assertSame($html, $this->sanitizer->sanitize($html));
    }

    /**
     * @return array<string, array{0: string, 1: string}>
     */
    public static function dangerousInput(): array
    {
        return [
            'script tag' => ['<p>a</p><script>alert(1)</script>', 'alert'],
            'inline event handler' => ['<p onclick="steal()">a</p>', 'onclick'],
            'img onerror' => ['<img src="x" onerror="steal()">', 'onerror'],
            'javascript link' => ['<a href="javascript:alert(1)">x</a>', 'javascript:'],
            'uppercase javascript link' => ['<a href="JaVaScRiPt:alert(1)">x</a>', 'alert'],
            'iframe' => ['<iframe src="https://evil.example"></iframe>', 'iframe'],
            'object' => ['<object data="evil.swf"></object>', 'object'],
            'form' => ['<form action="https://evil.example"><input name="x"></form>', 'form'],
            'svg with script' => ['<svg onload="steal()"><script>x</script></svg>', 'onload'],
            'style expression' => ['<p style="width: expression(alert(1))">a</p>', 'expression'],
            'style javascript url' => ['<p style="background: url(javascript:alert(1))">a</p>', 'javascript'],
        ];
    }

    #[DataProvider('dangerousInput')]
    public function test_dangerous_markup_is_removed(string $input, string $forbidden): void
    {
        $this->assertStringNotContainsStringIgnoringCase($forbidden, $this->sanitizer->sanitize($input));
    }

    public function test_text_inside_removed_tags_is_preserved(): void
    {
        $result = $this->sanitizer->sanitize('<p>Vorher</p><custom-tag>Sichtbarer Text</custom-tag>');

        $this->assertStringContainsString('Sichtbarer Text', $result);
        $this->assertStringNotContainsString('custom-tag', $result);
    }

    public function test_safe_links_keep_their_target(): void
    {
        $result = $this->sanitizer->sanitize('<a href="https://example.com/seite">Link</a>');

        $this->assertStringContainsString('href="https://example.com/seite"', $result);
    }

    public function test_html_comments_are_removed(): void
    {
        $this->assertStringNotContainsString('geheim', $this->sanitizer->sanitize('<p>a</p><!-- geheim -->'));
    }
}
