<?php

namespace Tests\Unit;

use App\Update\PackageExtractor;
use App\Update\Swapper;
use App\Update\UpdateException;
use PHPUnit\Framework\TestCase;
use ZipArchive;

class PackageExtractorTest extends TestCase
{
    private string $base;

    protected function setUp(): void
    {
        parent::setUp();

        $this->base = sys_get_temp_dir().'/extractor-test-'.bin2hex(random_bytes(4));
        mkdir($this->base);
    }

    protected function tearDown(): void
    {
        (new Swapper)->removeTree($this->base);

        parent::tearDown();
    }

    /**
     * @param  array<string, string>  $files
     */
    private function zip(array $files, ?callable $tweak = null): string
    {
        $path = $this->base.'/package-'.bin2hex(random_bytes(3)).'.zip';
        $zip = new ZipArchive;
        $zip->open($path, ZipArchive::CREATE);

        foreach ($files as $name => $content) {
            $zip->addFromString($name, $content);
        }

        if ($tweak) {
            $tweak($zip);
        }

        $zip->close();

        return $path;
    }

    private function assertRefused(string $zip, string $messagePart): void
    {
        $target = $this->base.'/target';

        try {
            (new PackageExtractor)->extract($zip, $target);
            $this->fail('The package should have been refused.');
        } catch (UpdateException $e) {
            $this->assertStringContainsString($messagePart, $e->getMessage());
        }

        $this->assertDirectoryDoesNotExist($target);
    }

    public function test_a_valid_package_is_extracted(): void
    {
        $zip = $this->zip(['app/Thing.php' => '<?php', 'artisan' => 'artisan', 'vendor/autoload.php' => 'x']);

        (new PackageExtractor)->extract($zip, $this->base.'/target');

        $this->assertSame('<?php', file_get_contents($this->base.'/target/app/Thing.php'));
        $this->assertSame('x', file_get_contents($this->base.'/target/vendor/autoload.php'));
    }

    public function test_zip_slip_is_refused_and_nothing_is_written(): void
    {
        $this->assertRefused($this->zip(['app/ok.php' => 'ok', 'app/../../evil.php' => 'evil']), 'unzulässigen Pfad');
        $this->assertFileDoesNotExist($this->base.'/evil.php');
    }

    public function test_absolute_and_backslash_paths_are_refused(): void
    {
        $this->assertRefused($this->zip(['/etc/cron.d/x' => 'x']), 'unzulässigen Pfad');
        $this->assertRefused($this->zip(['app\\evil.php' => 'x']), 'unzulässigen Pfad');
        $this->assertRefused($this->zip(['C:/evil.php' => 'x']), 'unzulässigen Pfad');
    }

    public function test_unexpected_top_level_entries_are_refused(): void
    {
        $this->assertRefused($this->zip(['app/ok.php' => 'ok', 'shell.php' => '<?php']), 'unerwartete Dateien');
    }

    public function test_symlinks_are_refused(): void
    {
        $zip = $this->zip(['app/link' => '/etc/passwd'], function (ZipArchive $zip) {
            $zip->setExternalAttributesName('app/link', ZipArchive::OPSYS_UNIX, 0120777 << 16);
        });

        $this->assertRefused($zip, 'symbolischen Link');
    }

    public function test_too_many_entries_are_refused(): void
    {
        $zip = $this->zip(['app/a' => 'a', 'app/b' => 'b', 'app/c' => 'c']);

        $this->expectException(UpdateException::class);

        (new PackageExtractor(maxEntries: 2))->extract($zip, $this->base.'/target');
    }

    public function test_unplausible_unpacked_size_is_refused(): void
    {
        $zip = $this->zip(['app/big.bin' => str_repeat('0', 5000)]);

        $this->expectException(UpdateException::class);
        $this->expectExceptionMessage('unplausibel groß');

        (new PackageExtractor(maxBytes: 1000))->extract($zip, $this->base.'/target');
    }

    public function test_something_that_is_not_a_zip_is_refused(): void
    {
        file_put_contents($this->base.'/fake.zip', 'not a zip');

        $this->assertRefused($this->base.'/fake.zip', 'kein gültiges ZIP');
    }
}
