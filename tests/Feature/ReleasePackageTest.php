<?php

namespace Tests\Feature;

use App\Release\LicenseInventory;
use App\Release\Manifest;
use App\Release\PackageBuilder;
use App\Release\Signer;
use Tests\TestCase;
use ZipArchive;

class ReleasePackageTest extends TestCase
{
    private string $source;

    private string $output;

    protected function setUp(): void
    {
        parent::setUp();

        $base = sys_get_temp_dir().'/release-test-'.bin2hex(random_bytes(4));
        $this->source = $base.'/source';
        $this->output = $base.'/out';

        // A miniature repository with everything that must and must not be shipped
        $this->createFiles([
            'app/Thing.php', 'config/app.php', 'lang/de.json', 'routes/web.php', 'vendor/autoload.php',
            'public/index.php', 'public/build/manifest.json', 'public/hot',
            'resources/views/welcome.blade.php', 'resources/js/app.js', 'resources/css/app.css',
            'database/migrations/2024_create.php', 'database/seeders/DatabaseSeeder.php',
            'database/factories/UserFactory.php', 'database/database.sqlite',
            'bootstrap/app.php', 'bootstrap/providers.php', 'bootstrap/cache/.gitignore', 'bootstrap/cache/services.php',
            'storage/app/.gitignore', 'storage/app/config.php', 'storage/app/install.json', 'storage/logs/.gitignore', 'storage/logs/laravel.log',
            'artisan', 'composer.json', 'composer.lock', 'LICENSE',
            'release/.htaccess', 'release/INSTALL.md',
            // development leftovers and secrets
            '.env', '.env.example', '.git/config', '.github/workflows/ci.yml', 'tests/Feature/ATest.php',
            'node_modules/pkg/index.js', 'docs/status.md', 'CLAUDE.md', 'README.md', 'concept.md', 'phpunit.xml',
            '.idea/workspace.xml', 'unknown-new-file.txt',
        ]);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg(dirname($this->source)));

        parent::tearDown();
    }

    /**
     * @param  array<int, string>  $paths
     */
    private function createFiles(array $paths): void
    {
        foreach ($paths as $path) {
            @mkdir(dirname($this->source.'/'.$path), 0777, true);
            file_put_contents($this->source.'/'.$path, 'content of '.$path);
        }
    }

    public function test_only_the_allow_list_is_assembled(): void
    {
        (new PackageBuilder($this->source))->assemble($this->output, '1.0.0');

        $this->assertSame([
            '.htaccess', 'INSTALL.md', 'LICENSE', 'VERSION',
            'app/Thing.php', 'artisan',
            'bootstrap/app.php', 'bootstrap/cache/.gitignore', 'bootstrap/providers.php',
            'composer.json', 'composer.lock', 'config/app.php',
            'database/migrations/2024_create.php', 'database/seeders/DatabaseSeeder.php',
            'lang/de.json',
            'public/build/manifest.json', 'public/index.php',
            'resources/views/welcome.blade.php', 'routes/web.php',
            'storage/app/.gitignore', 'storage/logs/.gitignore',
            'vendor/autoload.php',
        ], Manifest::files($this->output));
    }

    public function test_the_version_file_holds_the_version(): void
    {
        (new PackageBuilder($this->source))->assemble($this->output, '1.2.3');

        $this->assertSame("1.2.3\n", file_get_contents($this->output.'/VERSION'));
    }

    public function test_a_missing_part_stops_the_build(): void
    {
        unlink($this->source.'/artisan');

        $this->expectExceptionMessage('Missing file: artisan');

        (new PackageBuilder($this->source))->assemble($this->output, '1.0.0');
    }

    public function test_the_command_refuses_to_build_without_a_signing_key(): void
    {
        config(['release.signing_key' => null]);

        $this->artisan('release:build', ['version' => '1.0.0', '--output' => $this->output])->assertFailed();

        $this->assertDirectoryDoesNotExist($this->output);
    }

    public function test_the_command_refuses_a_malformed_version(): void
    {
        $this->artisan('release:build', ['version' => 'latest', '--output' => $this->output])->assertFailed();
    }

    public function test_the_command_builds_a_signed_zip_of_this_repository(): void
    {
        if (! is_dir(base_path('public/build'))) {
            $this->markTestSkipped('public/build is missing (npm run build).');
        }

        $keys = Signer::generateKeyPair();
        config(['release.signing_key' => $keys['secret'], 'release.public_keys' => [$keys['public']]]);

        $this->artisan('release:build', ['version' => '1.0.0', '--output' => $this->output])->assertSuccessful();

        $zip = new ZipArchive;
        $this->assertTrue($zip->open($this->output.'/fossmema-1.0.0.zip') === true);
        $names = [];
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $names[] = (string) $zip->getNameIndex($i);
        }
        $zip->close();

        $this->assertContains('manifest.json', $names);
        $this->assertContains('manifest.sig', $names);
        $this->assertContains('artisan', $names);
        $this->assertContains(LicenseInventory::FILE, $names);

        $licenses = json_decode((string) file_get_contents($this->output.'/fossmema-1.0.0/'.LicenseInventory::FILE), true)['components'];
        $found = array_column($licenses, 'ecosystem', 'name');
        $this->assertSame('composer', $found['laravel/framework'] ?? null);
        $this->assertSame('npm', $found['alpinejs'] ?? null);
        $this->assertArrayNotHasKey('phpunit/phpunit', $found);

        $this->assertSame([], array_values(preg_grep('#^(tests|docs|node_modules|\.git|\.env|database/factories)#', $names)));
        $this->assertSame([], Manifest::verify($this->output.'/fossmema-1.0.0', [$keys['public']]));
        $this->assertStringStartsWith(hash_file('sha256', $this->output.'/fossmema-1.0.0.zip'), (string) file_get_contents($this->output.'/fossmema-1.0.0.zip.sha256'));
    }

    public function test_the_command_refuses_a_key_that_installations_do_not_know(): void
    {
        if (! is_dir(base_path('public/build'))) {
            $this->markTestSkipped('public/build is missing (npm run build).');
        }

        config([
            'release.signing_key' => Signer::generateKeyPair()['secret'],
            'release.public_keys' => [Signer::generateKeyPair()['public']],
        ]);

        $this->artisan('release:build', ['version' => '1.0.0', '--output' => $this->output])->assertFailed();

        $this->assertFileDoesNotExist($this->output.'/fossmema-1.0.0.zip');
    }
}
