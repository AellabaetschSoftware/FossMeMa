<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Release\Signer;
use App\Update\UpdateException;
use App\Update\UpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\BuildsReleasePackages;
use Tests\TestCase;

class UpdatePrepareTest extends TestCase
{
    use BuildsReleasePackages;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->setUpReleaseEnvironment('1.0.0');
    }

    protected function tearDown(): void
    {
        $this->tearDownReleaseEnvironment();

        parent::tearDown();
    }

    private function service(): UpdateService
    {
        return app(UpdateService::class);
    }

    private function assertRefused(string $zip, string $messagePart): void
    {
        try {
            $this->service()->prepare($zip);
            $this->fail('The package should have been refused.');
        } catch (UpdateException $e) {
            $this->assertStringContainsString($messagePart, $e->getMessage());
        }

        $this->assertSame([], glob(config('release.update_dir').'/*') ?: [], 'no staging directory may remain');
        $failed = AuditLog::where('action', AuditAction::SystemUpdateFailed)->get();
        $this->assertCount(1, $failed);
        $this->assertStringContainsString($messagePart, $failed->first()->new_values['reason']);
    }

    public function test_a_valid_newer_package_becomes_a_candidate(): void
    {
        $candidate = $this->service()->prepare($this->releaseZip('1.1.0'));

        $this->assertSame('1.0.0', $candidate->from);
        $this->assertSame('1.1.0', $candidate->to);
        $this->assertGreaterThan(10, $candidate->files);
        $this->assertSame('1.1.0', $this->service()->candidate($candidate->id)?->to);
        $this->assertDirectoryExists(config('release.update_dir').'/'.$candidate->id.'/staging');
    }

    public function test_a_candidate_can_be_discarded(): void
    {
        $candidate = $this->service()->prepare($this->releaseZip('1.1.0'));

        $this->service()->discard($candidate->id);

        $this->assertNull($this->service()->candidate($candidate->id));
        $this->assertDirectoryDoesNotExist(config('release.update_dir').'/'.$candidate->id);
    }

    public function test_a_changed_file_is_refused(): void
    {
        $zip = $this->releaseZip('1.1.0', tamper: fn (string $dir) => file_put_contents($dir.'/app/file.txt', 'backdoor'));

        $this->assertRefused($zip, 'app/file.txt');
    }

    public function test_an_extra_file_is_refused(): void
    {
        $zip = $this->releaseZip('1.1.0', tamper: fn (string $dir) => file_put_contents($dir.'/app/extra.php', '<?php'));

        $this->assertRefused($zip, 'app/extra.php');
    }

    public function test_a_signature_of_another_key_is_refused(): void
    {
        $zip = $this->releaseZip('1.1.0', secretKey: Signer::generateKeyPair()['secret']);

        $this->assertRefused($zip, 'nicht vertrauenswürdig');
    }

    public function test_an_older_or_equal_version_is_refused(): void
    {
        $this->assertRefused($this->releaseZip('0.9.0'), 'nicht neuer');
    }

    public function test_the_same_version_is_refused(): void
    {
        $this->assertRefused($this->releaseZip('1.0.0'), 'nicht neuer');
    }

    public function test_a_package_needing_a_newer_php_is_refused(): void
    {
        $this->assertRefused($this->releaseZip('1.1.0', minPhp: '99.0.0'), 'benötigt PHP 99.0.0');
    }

    public function test_a_development_checkout_is_never_updated(): void
    {
        file_put_contents(config('release.update_root').'/VERSION', "dev\n");

        $this->assertRefused($this->releaseZip('1.1.0'), 'keine Installation aus einem Release-Paket');
    }

    public function test_a_file_that_is_not_a_zip_is_refused(): void
    {
        file_put_contents($this->updateBase.'/x.zip', 'nope');

        $this->assertRefused($this->updateBase.'/x.zip', 'kein gültiges ZIP');
    }

    public function test_a_candidate_id_cannot_escape_the_update_directory(): void
    {
        $this->assertNull($this->service()->candidate('../../etc'));
    }
}
