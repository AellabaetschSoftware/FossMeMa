<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Blade;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class BadgeComponentTest extends TestCase
{
    /**
     * @return array<string, array{0: string}>
     */
    public static function colors(): array
    {
        return array_combine(
            ['gray', 'green', 'red', 'yellow', 'blue', 'indigo', 'orange', 'purple'],
            array_map(fn ($c) => [$c], ['gray', 'green', 'red', 'yellow', 'blue', 'indigo', 'orange', 'purple']),
        );
    }

    #[DataProvider('colors')]
    public function test_every_color_has_light_and_dark_classes(string $color): void
    {
        $html = Blade::render('<x-badge :color="$color">Text</x-badge>', ['color' => $color]);

        $this->assertStringContainsString("bg-{$color}-100", $html);
        $this->assertStringContainsString('dark:bg-', $html);
        $this->assertStringContainsString('dark:text-', $html);
        $this->assertStringContainsString('>Text</span>', $html);
    }

    public function test_unknown_colors_fall_back_to_gray(): void
    {
        $this->assertStringContainsString('bg-gray-100', Blade::render('<x-badge color="pink">x</x-badge>'));
    }

    public function test_extra_classes_are_kept(): void
    {
        $this->assertStringContainsString('mr-1', Blade::render('<x-badge color="blue" class="mr-1">x</x-badge>'));
    }

    public function test_views_never_build_tailwind_classes_from_variables(): void
    {
        // Tailwind generates only classes that appear literally in the source, e.g. bg-{{ $color }}-100 gets no styling
        $offenders = [];
        foreach (new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(resource_path('views'))) as $file) {
            if ($file->isFile() && preg_match('/(?:bg|text|border|ring)-\{\{/', file_get_contents($file->getPathname()))) {
                $offenders[] = str_replace(resource_path('views').'/', '', $file->getPathname());
            }
        }

        $this->assertSame([], $offenders, 'Use x-badge or a lookup table with literal classes');
    }
}
