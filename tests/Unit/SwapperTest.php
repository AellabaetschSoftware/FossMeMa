<?php

namespace Tests\Unit;

use App\Update\Swapper;
use App\Update\UpdateException;
use PHPUnit\Framework\TestCase;

class SwapperTest extends TestCase
{
    private string $base;

    private string $root;

    private string $staging;

    private string $previous;

    protected function setUp(): void
    {
        parent::setUp();

        $this->base = sys_get_temp_dir().'/swapper-test-'.bin2hex(random_bytes(4));
        $this->root = $this->base.'/root';
        $this->staging = $this->base.'/staging';
        $this->previous = $this->base.'/previous';

        $this->tree($this->root, 'old');
        $this->tree($this->staging, 'new');
        mkdir($this->root.'/storage/app', 0777, true);
        file_put_contents($this->root.'/storage/app/config.php', 'secret config');
        file_put_contents($this->root.'/.htaccess', 'host settings');
        file_put_contents($this->root.'/php.ini', 'custom');
    }

    protected function tearDown(): void
    {
        (new Swapper)->removeTree($this->base);

        parent::tearDown();
    }

    private function tree(string $dir, string $content): void
    {
        foreach (Swapper::DIRECTORIES as $directory) {
            mkdir($dir.'/'.$directory, 0777, true);
            file_put_contents($dir.'/'.$directory.'/file.txt', $content.' '.$directory);
        }

        foreach (Swapper::FILES as $file) {
            file_put_contents($dir.'/'.$file, $content.' '.$file);
        }
    }

    public function test_all_parts_are_replaced_and_the_old_ones_kept(): void
    {
        (new Swapper)->apply($this->root, $this->staging, $this->previous);

        $this->assertSame('new app', file_get_contents($this->root.'/app/file.txt'));
        $this->assertSame('new VERSION', file_get_contents($this->root.'/VERSION'));
        $this->assertSame('old app', file_get_contents($this->previous.'/app/file.txt'));
        $this->assertSame('old vendor', file_get_contents($this->previous.'/vendor/file.txt'));
    }

    public function test_storage_htaccess_and_foreign_files_are_untouched(): void
    {
        (new Swapper)->apply($this->root, $this->staging, $this->previous);

        $this->assertSame('secret config', file_get_contents($this->root.'/storage/app/config.php'));
        $this->assertSame('host settings', file_get_contents($this->root.'/.htaccess'));
        $this->assertSame('custom', file_get_contents($this->root.'/php.ini'));
    }

    public function test_a_second_update_replaces_the_previous_backup(): void
    {
        $swapper = new Swapper;
        $swapper->apply($this->root, $this->staging, $this->previous);

        $this->tree($this->base.'/staging2', 'newer');
        $swapper->apply($this->root, $this->base.'/staging2', $this->previous);

        $this->assertSame('newer app', file_get_contents($this->root.'/app/file.txt'));
        $this->assertSame('new app', file_get_contents($this->previous.'/app/file.txt'));
    }

    public function test_a_failure_halfway_leaves_the_old_code_in_place(): void
    {
        (new Swapper)->removeTree($this->staging.'/routes');

        try {
            (new Swapper)->apply($this->root, $this->staging, $this->previous);
            $this->fail('The swap should have failed.');
        } catch (UpdateException $e) {
            $this->assertStringContainsString('routes', $e->getMessage());
        }

        foreach (Swapper::DIRECTORIES as $directory) {
            $this->assertSame('old '.$directory, file_get_contents($this->root.'/'.$directory.'/file.txt'));
        }
        foreach (Swapper::FILES as $file) {
            $this->assertSame('old '.$file, file_get_contents($this->root.'/'.$file));
        }
    }

    public function test_the_working_directory_is_left_alone_and_restored(): void
    {
        $before = getcwd();
        chdir($this->root.'/app');

        try {
            (new Swapper)->apply($this->root, $this->staging, $this->previous);

            // The directory the request ran in was swapped; the process is back at that path afterwards
            $this->assertSame(realpath($this->root.'/app'), realpath(getcwd()));
        } finally {
            chdir($before);
        }
    }

    public function test_rollback_restores_the_previous_code(): void
    {
        $swapper = new Swapper;
        $swapper->apply($this->root, $this->staging, $this->previous);

        $swapper->rollback($this->root, $this->previous);

        $this->assertSame('old app', file_get_contents($this->root.'/app/file.txt'));
        $this->assertSame('old VERSION', file_get_contents($this->root.'/VERSION'));
    }
}
