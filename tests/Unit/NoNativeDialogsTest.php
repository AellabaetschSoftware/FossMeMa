<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Questions to the user go through the shared confirmation dialog (`data-confirm`, see resources/js/ui-actions.js),
 * not through the browser's own confirm/alert/prompt boxes, which ignore the design and the dark mode.
 */
class NoNativeDialogsTest extends TestCase
{
    public function test_scripts_and_views_do_not_use_native_dialogs(): void
    {
        $root = dirname(__DIR__, 2).'/resources';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root));
        $checked = 0;

        foreach ($files as $file) {
            $path = $file->getPathname();

            if (! preg_match('/\.(js|blade\.php)$/', $path)) {
                continue;
            }

            $checked++;
            $this->assertDoesNotMatchRegularExpression('/\b(window\.)?(confirm|alert|prompt)\s*\(/', file_get_contents($path), str_replace($root, 'resources', $path).': native dialog');
        }

        $this->assertGreaterThan(20, $checked);
    }

    public function test_every_confirmation_has_a_title_and_a_button_label(): void
    {
        $views = dirname(__DIR__, 2).'/resources/views';
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views));
        $found = 0;

        foreach ($files as $file) {
            if (! str_ends_with($file->getPathname(), '.blade.php')) {
                continue;
            }

            $source = file_get_contents($file->getPathname());
            $relative = ltrim(str_replace($views, '', $file->getPathname()), '/');

            $found += preg_match_all('/\sdata-confirm="/', $source);
            $this->assertSame(
                preg_match_all('/\sdata-confirm="/', $source),
                preg_match_all('/\sdata-confirm-title="/', $source),
                "$relative: every data-confirm needs a data-confirm-title"
            );
            $this->assertSame(
                preg_match_all('/\sdata-confirm="/', $source),
                preg_match_all('/\sdata-confirm-button="/', $source),
                "$relative: every data-confirm needs a data-confirm-button"
            );
        }

        $this->assertGreaterThan(10, $found);
    }
}
