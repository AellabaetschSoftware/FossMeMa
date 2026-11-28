<?php

namespace Tests\Unit;

use App\Release\Manifest;
use App\Release\Signer;
use PHPUnit\Framework\TestCase;

class ManifestTest extends TestCase
{
    private string $root;

    /** @var array{public: string, secret: string} */
    private array $keys;

    protected function setUp(): void
    {
        parent::setUp();

        $this->root = sys_get_temp_dir().'/manifest-test-'.bin2hex(random_bytes(4));
        mkdir($this->root.'/app', 0777, true);
        file_put_contents($this->root.'/artisan', 'artisan');
        file_put_contents($this->root.'/app/Thing.php', '<?php // thing');

        $this->keys = Signer::generateKeyPair();
        $this->sign();
    }

    protected function tearDown(): void
    {
        exec('rm -rf '.escapeshellarg($this->root));

        parent::tearDown();
    }

    private function sign(?string $manifest = null): void
    {
        $manifest ??= Manifest::build($this->root, '1.2.3', '8.4.0');
        file_put_contents($this->root.'/manifest.json', $manifest);
        file_put_contents($this->root.'/manifest.sig', Signer::sign($manifest, $this->keys['secret']));
    }

    /**
     * @return array<int, string>
     */
    private function problems(): array
    {
        return Manifest::verify($this->root, [$this->keys['public']]);
    }

    public function test_an_intact_signed_package_has_no_problems(): void
    {
        $this->assertSame([], $this->problems());
        $this->assertSame(['version' => '1.2.3', 'min_php' => '8.4.0'], Manifest::read($this->root));
    }

    public function test_the_manifest_lists_every_file_but_not_itself(): void
    {
        $files = json_decode((string) file_get_contents($this->root.'/manifest.json'), true)['files'];

        $this->assertSame(['app/Thing.php', 'artisan'], array_keys($files));
    }

    public function test_a_changed_file_is_reported(): void
    {
        file_put_contents($this->root.'/app/Thing.php', '<?php // thing!');

        $this->assertSame(['Changed file: app/Thing.php'], $this->problems());
    }

    public function test_a_deleted_file_is_reported(): void
    {
        unlink($this->root.'/artisan');

        $this->assertSame(['Missing file: artisan'], $this->problems());
    }

    public function test_an_added_file_is_reported(): void
    {
        file_put_contents($this->root.'/app/Backdoor.php', '<?php');

        $this->assertSame(['File not in the manifest: app/Backdoor.php'], $this->problems());
    }

    public function test_a_changed_manifest_breaks_the_signature(): void
    {
        $json = (string) file_get_contents($this->root.'/manifest.json');
        file_put_contents($this->root.'/manifest.json', str_replace('1.2.3', '9.9.9', $json));

        $this->assertSame(['The signature of the manifest is not valid.'], $this->problems());
    }

    public function test_a_signature_of_another_key_is_refused(): void
    {
        $this->assertSame(
            ['The signature of the manifest is not valid.'],
            Manifest::verify($this->root, [Signer::generateKeyPair()['public']])
        );
    }

    public function test_missing_manifest_files_are_reported(): void
    {
        unlink($this->root.'/manifest.sig');

        $this->assertSame(['manifest.json or manifest.sig is missing.'], $this->problems());
    }

    public function test_unsafe_paths_in_a_signed_manifest_are_never_read(): void
    {
        $outside = dirname($this->root).'/outside-'.bin2hex(random_bytes(4));
        file_put_contents($outside, 'secret');

        $json = json_encode(['version' => '1', 'min_php' => '8.4.0', 'files' => [
            '../'.basename($outside) => hash('sha256', 'secret'),
            '/etc/passwd' => 'x',
            'a\\b' => 'x',
        ]]);
        $this->sign($json);

        $problems = $this->problems();
        unlink($outside);

        $this->assertContains('Unsafe path in the manifest: ../'.basename($outside), $problems);
        $this->assertContains('Unsafe path in the manifest: /etc/passwd', $problems);
        $this->assertContains('Unsafe path in the manifest: a\\b', $problems);
    }
}
