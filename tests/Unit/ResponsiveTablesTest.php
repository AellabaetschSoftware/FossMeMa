<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

/**
 * Tables must reflow into cards on small screens instead of scrolling sideways (class `table-stack`).
 */
class ResponsiveTablesTest extends TestCase
{
    /** Tables that deliberately keep the table layout (checkbox selection list). */
    private const EXCEPTIONS = [
        'correspondence/create.blade.php',
    ];

    public function test_every_table_uses_the_responsive_stack_class(): void
    {
        $views = dirname(__DIR__, 2).'/resources/views';
        $iterator = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($views));
        $checked = 0;

        foreach ($iterator as $file) {
            if (! str_ends_with($file->getPathname(), '.blade.php')) {
                continue;
            }

            $relative = ltrim(str_replace($views, '', $file->getPathname()), '/');

            if (in_array($relative, self::EXCEPTIONS, true)) {
                continue;
            }

            preg_match_all('/<table\b[^>]*>/', file_get_contents($file->getPathname()), $tables);

            foreach ($tables[0] as $tag) {
                $checked++;
                $this->assertStringContainsString('table-stack', $tag, "A table in {$relative} needs the class table-stack");
            }
        }

        $this->assertGreaterThan(10, $checked);
    }
}
