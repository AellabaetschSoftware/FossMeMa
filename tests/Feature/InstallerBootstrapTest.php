<?php

namespace Tests\Feature;

use App\Providers\InstallerServiceProvider;
use Tests\TestCase;

class InstallerBootstrapTest extends TestCase
{
    private string $marker;

    private string $keyFile;

    protected function setUp(): void
    {
        parent::setUp();

        $this->marker = sys_get_temp_dir().'/fmm-marker-'.uniqid().'.json';
        $this->keyFile = sys_get_temp_dir().'/fmm-key-'.uniqid();
        config([
            'installer.enabled' => true,
            'installer.marker' => $this->marker,
            'installer.key_path' => $this->keyFile,
            'app.key' => '',
        ]);

        // The application has booted before the test changed the configuration: run the provider like a real boot would
        (new InstallerServiceProvider($this->app))->register();
    }

    protected function tearDown(): void
    {
        @unlink($this->marker);
        @unlink($this->keyFile);

        parent::tearDown();
    }

    public function test_not_installed_redirects_everything_to_the_wizard(): void
    {
        $this->get('/dashboard')->assertRedirect(route('install.index'));
        $this->get('/login')->assertRedirect(route('install.index'));
        $this->get('/up')->assertOk();
        $this->get('/install')->assertOk();
    }

    public function test_installed_answers_404_for_the_wizard(): void
    {
        file_put_contents($this->marker, '{"version":"dev"}');

        $this->get('/install')->assertNotFound();
        $this->get('/install/database')->assertNotFound();
        $this->get('/login')->assertOk();
    }

    public function test_not_installed_uses_file_sessions_and_a_generated_key(): void
    {
        config(['session.driver' => 'database', 'cache.default' => 'database']);

        (new InstallerServiceProvider($this->app))->register();

        $this->assertSame('file', config('session.driver'));
        $this->assertSame('file', config('cache.default'));
        $this->assertStringStartsWith('base64:', (string) config('app.key'));
        $this->assertFileExists($this->keyFile);

        $key = config('app.key');
        config(['app.key' => '']);
        (new InstallerServiceProvider($this->app))->register();
        $this->assertSame($key, config('app.key'), 'the key stays the same across requests');
    }

    public function test_an_installed_application_keeps_its_configuration(): void
    {
        file_put_contents($this->marker, '{"version":"dev"}');
        @unlink($this->keyFile);
        config(['session.driver' => 'database', 'cache.default' => 'database', 'app.key' => 'base64:abc']);

        (new InstallerServiceProvider($this->app))->register();

        $this->assertSame('database', config('session.driver'));
        $this->assertSame('base64:abc', config('app.key'));
        $this->assertFileDoesNotExist($this->keyFile);
    }

    public function test_the_redirect_keeps_a_subdirectory_base_path(): void
    {
        $response = $this->call('GET', '/verein/dashboard', [], [], [], [
            'SCRIPT_NAME' => '/verein/index.php',
            'SCRIPT_FILENAME' => base_path('public/index.php'),
            'PHP_SELF' => '/verein/index.php',
        ]);

        $response->assertRedirect('http://localhost/verein/install');
    }
}
