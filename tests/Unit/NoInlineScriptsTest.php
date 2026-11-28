<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * The Content-Security-Policy does not allow inline JavaScript. Views therefore must not contain inline
 * event handlers, `<script>` without nonce or `<style>` elements (use data attributes, resources/js and app.css).
 */
class NoInlineScriptsTest extends TestCase
{
    /** Rendered to PDF only, never served to a browser. */
    private const EXCEPTIONS = ['correspondence/pdf-letter.blade.php'];

    public function test_views_contain_no_inline_javascript_or_style_elements(): void
    {
        $views = dirname(__DIR__, 2).'/resources/views';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views));
        $checked = 0;

        foreach ($files as $file) {
            if (! str_ends_with($file->getPathname(), '.blade.php')) {
                continue;
            }

            $relative = ltrim(str_replace($views, '', $file->getPathname()), '/');

            if (in_array($relative, self::EXCEPTIONS, true)) {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            $checked++;

            $this->assertDoesNotMatchRegularExpression('/\son(click|submit|change|input|load|error|keyup|keydown|mouse\w+|focus|blur)\s*=/i', $source, "{$relative}: inline event handler (use data attributes)");
            $this->assertDoesNotMatchRegularExpression('/<script(?![^>]*\snonce=)/i', $source, "{$relative}: <script> without nonce");
            $this->assertDoesNotMatchRegularExpression('/<style\b/i', $source, "{$relative}: <style> element (put the rules into app.css)");
            $this->assertDoesNotMatchRegularExpression('/javascript:/i', $source, "{$relative}: javascript: URL");
        }

        $this->assertGreaterThan(30, $checked);
    }
}
