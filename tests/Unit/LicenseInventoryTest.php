<?php

namespace Tests\Unit;

use App\Release\LicenseInventory;
use PHPUnit\Framework\TestCase;

class LicenseInventoryTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/licenses-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/vendor/composer', 0777, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->root));

        parent::tearDown();
    }

    /**
     * @param  array<int, array<string, mixed>>  $packages
     * @param  array<int, string>  $dev
     */
    private function installed(array $packages, array $dev = []): void
    {
        file_put_contents($this->root.'/vendor/composer/installed.json', json_encode([
            'packages' => $packages, 'dev' => false, 'dev-package-names' => $dev,
        ]));
    }

    private function file(string $path, string $content): void
    {
        if (! is_dir(dirname($this->root.'/'.$path))) {
            mkdir(dirname($this->root.'/'.$path), 0777, true);
        }
        file_put_contents($this->root.'/'.$path, $content);
    }

    /**
     * @return array<string, mixed>
     */
    private function package(string $name, string $dir, array $extra = []): array
    {
        return array_merge(['name' => $name, 'version' => '1.2.3', 'install-path' => '../'.$dir, 'license' => ['MIT']], $extra);
    }

    public function test_composer_packages_carry_version_license_homepage_and_text(): void
    {
        $this->installed([$this->package('acme/lib', 'acme/lib', ['homepage' => 'https://example.test'])]);
        $this->file('vendor/acme/lib/LICENSE', 'MIT text');

        $this->assertSame([[
            'name' => 'acme/lib', 'version' => '1.2.3', 'ecosystem' => 'composer', 'licenses' => ['MIT'],
            'homepage' => 'https://example.test', 'text' => 'MIT text',
        ]], (new LicenseInventory($this->root))->composer());
    }

    public function test_a_package_without_a_license_file_gets_the_marker(): void
    {
        $this->installed([$this->package('acme/bare', 'acme/bare')]);
        mkdir($this->root.'/vendor/acme/bare', 0777, true);

        $entry = (new LicenseInventory($this->root))->composer()[0];

        $this->assertSame(LicenseInventory::MISSING_TEXT, $entry['text']);
        $this->assertNull($entry['homepage']);
    }

    public function test_dev_packages_are_excluded(): void
    {
        $this->installed([
            $this->package('acme/lib', 'acme/lib'),
            $this->package('dev/tool', 'dev/tool'),
        ], ['dev/tool']);

        $names = array_column((new LicenseInventory($this->root))->composer(), 'name');

        $this->assertSame(['acme/lib'], $names);
    }

    public function test_license_files_are_found_case_insensitively_and_with_other_names(): void
    {
        $this->installed([
            $this->package('a/one', 'a/one'), $this->package('a/two', 'a/two'), $this->package('a/three', 'a/three'),
        ]);
        $this->file('vendor/a/one/license.md', 'one');
        $this->file('vendor/a/two/COPYING', 'two');
        $this->file('vendor/a/three/LICENCE.txt', 'three');

        $texts = array_column((new LicenseInventory($this->root))->composer(), 'text', 'name');

        $this->assertSame(['a/one' => 'one', 'a/three' => 'three', 'a/two' => 'two'], $texts);
    }

    public function test_npm_reads_only_the_bundled_list(): void
    {
        $this->installed([]);
        $this->file('node_modules/alpinejs/package.json', json_encode(['name' => 'alpinejs', 'version' => '3.1.0', 'license' => 'MIT', 'homepage' => 'https://alpinejs.dev']));
        $this->file('node_modules/alpinejs/LICENSE.md', 'alpine text');
        $this->file('node_modules/unrelated/package.json', json_encode(['name' => 'unrelated', 'version' => '1.0.0', 'license' => 'MIT']));

        $npm = (new LicenseInventory($this->root))->npm();

        $this->assertSame(['alpinejs'], array_column($npm, 'name'));
        $this->assertSame(['MIT'], $npm[0]['licenses']);
        $this->assertSame('npm', $npm[0]['ecosystem']);
        $this->assertSame('alpine text', $npm[0]['text']);
    }

    public function test_json_survives_invalid_utf8(): void
    {
        $this->installed([$this->package('acme/lib', 'acme/lib')]);
        $this->file('vendor/acme/lib/LICENSE', "bad \xB1\x31 bytes");

        $json = (new LicenseInventory($this->root))->json();

        $this->assertCount(1, json_decode($json, true)['components']);
    }

    public function test_for_page_reads_the_generated_file(): void
    {
        $this->installed([]);
        $this->file(LicenseInventory::FILE, json_encode(['components' => [
            ['name' => 'x/y', 'version' => '1', 'ecosystem' => 'composer', 'licenses' => ['MIT'], 'homepage' => null, 'text' => 't'],
        ]]));

        $page = LicenseInventory::forPage($this->root);

        $this->assertTrue($page['complete']);
        $this->assertSame('x/y', $page['components'][0]['name']);
    }

    public function test_for_page_falls_back_to_composer_when_the_file_is_missing_or_corrupt(): void
    {
        $this->installed([$this->package('acme/lib', 'acme/lib')]);
        $this->file('vendor/acme/lib/LICENSE', 'MIT text');

        $missing = LicenseInventory::forPage($this->root);
        $this->file(LicenseInventory::FILE, '{not json');
        $corrupt = LicenseInventory::forPage($this->root);

        foreach ([$missing, $corrupt] as $page) {
            $this->assertFalse($page['complete']);
            $this->assertSame(['acme/lib'], array_column($page['components'], 'name'));
        }
    }

    public function test_every_production_npm_dependency_is_in_the_bundled_list(): void
    {
        $package = json_decode((string) file_get_contents(dirname(__DIR__, 2).'/package.json'), true);

        foreach (array_keys($package['dependencies']) as $name) {
            $this->assertContains($name, LicenseInventory::BUNDLED_NPM);
        }

        $this->assertArrayHasKey('alpinejs', $package['dependencies']);
    }

    public function test_transitive_runtime_dependencies_of_bundled_packages_are_listed(): void
    {
        $this->installed([]);
        $this->file('node_modules/alpinejs/package.json', json_encode(['version' => '1', 'license' => 'MIT', 'dependencies' => ['@vue/reactivity' => '^3']]));
        $this->file('node_modules/@vue/reactivity/package.json', json_encode(['version' => '3', 'license' => 'MIT', 'dependencies' => ['@vue/shared' => '3']]));
        $this->file('node_modules/@vue/shared/package.json', json_encode(['version' => '3', 'license' => 'MIT']));

        $this->assertSame(['@vue/reactivity', '@vue/shared', 'alpinejs'], array_column((new LicenseInventory($this->root))->npm(), 'name'));
    }

    public function test_a_package_without_a_license_file_uses_the_checked_in_text(): void
    {
        $this->installed([]);
        $this->file('node_modules/alpinejs/package.json', json_encode(['version' => '3', 'license' => 'MIT']));

        $text = (new LicenseInventory($this->root))->npm()[0]['text'];

        $this->assertStringContainsString('Caleb Porzio', $text);
    }

    public function test_every_bundled_npm_package_of_this_repository_has_a_license_text(): void
    {
        $root = dirname(__DIR__, 2);
        if (! is_dir($root.'/node_modules/alpinejs')) {
            $this->markTestSkipped('node_modules is missing (npm ci).');
        }

        $npm = (new LicenseInventory($root))->npm();

        $this->assertContains('@vue/reactivity', array_column($npm, 'name'));
        $this->assertContains('@kurkle/color', array_column($npm, 'name'));
        foreach ($npm as $component) {
            $this->assertNotSame(LicenseInventory::MISSING_TEXT, $component['text'], $component['name']);
            $this->assertNotSame([], $component['licenses'], $component['name']);
        }
    }

    public function test_several_license_files_are_all_shown(): void
    {
        $this->installed([$this->package('acme/lib', 'acme/lib')]);
        $this->file('vendor/acme/lib/LICENSE', 'MIT text');
        $this->file('vendor/acme/lib/LICENSE-for-embedded', 'Apache text');

        $text = (new LicenseInventory($this->root))->composer()[0]['text'];

        $this->assertStringContainsString('LICENSE'."\n".'MIT text', $text);
        $this->assertStringContainsString('LICENSE-for-embedded'."\n".'Apache text', $text);
    }

    public function test_for_page_falls_back_when_an_entry_has_the_wrong_shape(): void
    {
        $this->installed([$this->package('acme/lib', 'acme/lib')]);
        $this->file('vendor/acme/lib/LICENSE', 'MIT text');

        foreach ([['components' => [['name' => 'x']]], ['components' => [1]]] as $content) {
            $this->file(LicenseInventory::FILE, json_encode($content));

            $page = LicenseInventory::forPage($this->root);

            $this->assertFalse($page['complete']);
            $this->assertSame(['acme/lib'], array_column($page['components'], 'name'));
        }
    }

    public function test_the_legacy_licenses_field_of_npm_packages_is_read(): void
    {
        $this->installed([]);
        $this->file('node_modules/alpinejs/package.json', json_encode(['version' => '3', 'licenses' => [['type' => 'MIT'], ['type' => 'Apache-2.0']]]));

        $this->assertSame(['MIT', 'Apache-2.0'], (new LicenseInventory($this->root))->npm()[0]['licenses']);
    }
}
