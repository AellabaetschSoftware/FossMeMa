<?php

namespace Tests\Feature;

use App\Support\Installation;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class InstallationStateTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private string $marker;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marker = sys_get_temp_dir().'/fmm-install-'.uniqid().'.json';
        config(['installer.enabled' => true, 'installer.marker' => $this->marker, 'app.key' => '']);
    }

    protected function tearDown(): void
    {
        @unlink($this->marker);

        parent::tearDown();
    }

    public function test_disabled_installer_counts_as_installed(): void
    {
        config(['installer.enabled' => false]);

        $this->assertTrue(Installation::isInstalled());
    }

    public function test_missing_marker_means_not_installed(): void
    {
        $this->assertFalse(Installation::isInstalled());
        $this->assertNull(Installation::version());
        $this->assertFileDoesNotExist($this->marker);
    }

    public function test_marker_means_installed_and_exposes_version(): void
    {
        Installation::markInstalled('1.2.3');

        $this->assertTrue(Installation::isInstalled());
        $this->assertSame('1.2.3', Installation::version());
        $this->assertArrayHasKey('installed_at', json_decode((string) file_get_contents($this->marker), true));
    }

    public function test_an_existing_installation_with_an_admin_is_adopted_and_marked(): void
    {
        $this->seedBaseData();
        $this->userWithRole('admin');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->assertTrue(Installation::isInstalled());
        $this->assertFileExists($this->marker);
        $this->assertSame(Installation::codeVersion(), Installation::version());
    }

    public function test_a_database_without_admin_is_not_adopted(): void
    {
        $this->seedBaseData();
        $this->userWithRole('readonly');
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->assertFalse(Installation::isInstalled());
        $this->assertFileDoesNotExist($this->marker);
    }

    public function test_nothing_is_adopted_without_an_app_key(): void
    {
        $this->seedBaseData();
        $this->userWithRole('admin');

        $this->assertFalse(Installation::isInstalled());
    }

    public function test_code_version_is_taken_from_the_version_file(): void
    {
        $this->assertSame(trim((string) file_get_contents(base_path('VERSION'))), Installation::codeVersion());
    }
}
