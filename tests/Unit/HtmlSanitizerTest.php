<?php

namespace Tests\Unit;

use App\Services\HtmlSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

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

    public function test_text_inside_harmless_wrappers_is_preserved(): void
    {
        $result = $this->sanitizer->sanitize('<p>Vorher</p><font color="red">Sichtbarer Text</font><center>Mitte</center>');

        $this->assertStringContainsString('Sichtbarer Text', $result);
        $this->assertStringContainsString('Mitte', $result);
        $this->assertStringNotContainsString('font', $result);
        $this->assertStringNotContainsString('center', $result);
    }

    public function test_unknown_elements_are_dropped_with_their_content(): void
    {
        $this->assertSame('<p>Vorher</p>', $this->sanitizer->sanitize('<p>Vorher</p><custom-tag>Unbekannt</custom-tag>'));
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

    /**
     * @return array<string, array{0: string, 1: array<int, string>}>
     */
    public static function bypassAttempts(): array
    {
        return [
            'tab inside the scheme' => ['<a href="java&#09;script:alert(1)">x</a>', ['script:', 'alert']],
            'newline inside the scheme' => ['<a href="java&#10;script:alert(1)">x</a>', ['script:']],
            'entity encoded scheme' => ['<a href="&#106;avascript:alert(1)">x</a>', ['avascript:']],
            'control character before the scheme' => ["<a href=\"\x01javascript:alert(1)\">x</a>", ['javascript']],
            'data html link' => ['<a href="data:text/html;base64,PHNjcmlwdD5hbGVydCgxKTwvc2NyaXB0Pg==">x</a>', ['data:']],
            'data xhtml link' => ['<a href="data:application/xhtml+xml;base64,PGh0bWw+">x</a>', ['data:']],
            'vbscript link' => ['<a href="vbscript:msgbox(1)">x</a>', ['vbscript']],
            'relative link' => ['<a href="/users/1/edit">x</a>', ['/users']],
            'plain http image' => ['<img src="http://evil.example/track.gif">', ['evil.example']],
            'svg data image' => ['<img src="data:image/svg+xml;base64,PHN2Zz4=" onload="x()">', ['onload']],
            'style overlay' => ['<div style="position:fixed;top:0;left:0;width:100%;height:100%">x</div>', ['position', 'fixed']],
            'style url' => ['<p style="background:url(https://evil.example/p.gif)">x</p>', ['evil.example', 'url(']],
            'style import' => ['<p style="@import \'https://evil.example/x.css\'">x</p>', ['import', 'evil.example']],
            'style var and calc' => ['<p style="width:calc(100% - var(--x))">x</p>', ['calc', 'var(']],
            'style escaped url' => ['<p style="background:\\75rl(https://evil.example)">x</p>', ['evil.example']],
            'id attribute' => ['<p id="menu">x</p>', ['id=']],
            'data attribute' => ['<p data-x="1" x-data="{}" @click="alert(1)">x</p>', ['data-x', 'x-data', '@click']],
            'target blank without rel' => ['<a href="https://example.com" target="_blank">x</a>', ['target']],
            'mutation xss with style and math' => ['<math><mtext><table><mglyph><style><!--</style><img title="--&gt;&lt;img src=1 onerror=alert(1)&gt;">', ['onerror=alert']],
            'svg anchor' => ['<svg><a xlink:href="javascript:alert(1)"><text>x</text></a></svg>', ['javascript']],
            'meta refresh' => ['<meta http-equiv="refresh" content="0;url=https://evil.example">', ['refresh', 'evil.example']],
            'base tag' => ['<base href="https://evil.example/"><a href="x">x</a>', ['evil.example']],
        ];
    }

    /**
     * @param  array<int, string>  $forbidden
     */
    #[DataProvider('bypassAttempts')]
    public function test_known_bypass_attempts_do_not_survive(string $input, array $forbidden): void
    {
        $result = $this->sanitizer->sanitize($input);

        foreach ($forbidden as $needle) {
            $this->assertStringNotContainsStringIgnoringCase($needle, $result, "'{$needle}' survived in: {$result}");
        }
    }

    public function test_links_get_rel_noopener_noreferrer(): void
    {
        $result = $this->sanitizer->sanitize('<a href="https://example.com" rel="opener">x</a>');

        $this->assertStringContainsString('rel="noopener noreferrer"', $result);
        $this->assertStringNotContainsString('opener"', str_replace('noopener noreferrer', '', $result));
    }

    public function test_allowed_links_and_formatting_styles_survive(): void
    {
        $result = $this->sanitizer->sanitize(
            '<p style="text-align:center; color:#cc0000; font-size: 12pt; position:absolute">a</p>'
            .'<a href="mailto:kasse@example.org">Mail</a><a href="tel:+49301234567">Tel</a>'
            .'<img src="https://example.org/logo.png" alt="Logo" width="80">'
        );

        $this->assertStringContainsString('text-align: center', $result);
        $this->assertStringContainsString('color: #cc0000', $result);
        $this->assertStringContainsString('font-size: 12pt', $result);
        $this->assertStringNotContainsString('position', $result);
        $this->assertStringContainsString('mailto:kasse&#64;example.org', $result);
        $this->assertStringContainsString('tel:&#43;49301234567', $result);
        $this->assertStringContainsString('src="https://example.org/logo.png"', $result);
    }

    public function test_tables_and_lists_from_the_editor_are_kept(): void
    {
        $html = '<table border="1"><thead><tr><th>A</th></tr></thead><tbody><tr><td colspan="2">B</td></tr></tbody></table><ol><li>1</li></ol><h2>Titel</h2><blockquote>Zitat</blockquote><hr>';

        $result = $this->sanitizer->sanitize($html);

        foreach (['<table border="1">', '<th>A</th>', 'colspan="2"', '<ol>', '<h2>Titel</h2>', '<blockquote>', '<hr'] as $needle) {
            $this->assertStringContainsString($needle, $result);
        }
    }

    public function test_large_documents_are_not_cut_off(): void
    {
        $html = str_repeat('<p>Absatz mit etwas Text.</p>', 2000);

        $this->assertStringEndsWith('</p>', HtmlSanitizer::sanitize($html));
        $this->assertSame(2000, substr_count(HtmlSanitizer::sanitize($html), '<p>'));
    }

    public function test_null_and_empty_input_give_an_empty_string(): void
    {
        $this->assertSame('', HtmlSanitizer::sanitize(null));
        $this->assertSame('', HtmlSanitizer::sanitize(''));
    }

    public function test_malformed_html_does_not_raise_an_error(): void
    {
        $result = $this->sanitizer->sanitize('<math><mtext><table><mglyph><style><!--</style><img title="--&gt;&lt;img src=1 onerror=alert(1)&gt;">');

        $this->assertStringNotContainsString('onerror=alert', $result);
    }
}
