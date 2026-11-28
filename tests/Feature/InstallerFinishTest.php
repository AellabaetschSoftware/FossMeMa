<?php

namespace Tests\Feature;

use App\Models\Club;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\EnablesInstaller;
use Tests\TestCase;

class InstallerFinishTest extends TestCase
{
    use EnablesInstaller;
    use RefreshDatabase;

    private bool $httpFaked = false;

    private const PASSWORD = 'Str0ng-Passw0rd!';

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        Club::instance()->update(['name' => 'SV Test']);
        $this->enableInstaller();
        file_put_contents($this->installerFiles['key'], (string) config('app.key'));
    }

    protected function tearDown(): void
    {
        $this->cleanUpInstaller();

        parent::tearDown();
    }

    /**
     * Submits the administrator form; the server's request to itself (self-check) is answered with 404 unless a test faked it.
     *
     * @param  array<string, mixed>  $data
     */
    private function submit(array $data): TestResponse
    {
        if (! $this->httpFaked) {
            Http::fake(['*' => Http::response('', 404)]);
        }

        return $this->post('/install/admin', $data);
    }

    /**
     * @param  array<string, mixed>  $overrides
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return array_merge(['name' => 'Erika Vorstand', 'email' => 'erika@example.org', 'password' => self::PASSWORD, 'password_confirmation' => self::PASSWORD], $overrides);
    }

    public function test_the_admin_is_created_with_the_admin_role_and_the_installation_is_marked(): void
    {
        $response = $this->submit($this->payload())->assertOk()->assertSee('Fertig');

        $user = User::where('email', 'erika@example.org')->firstOrFail();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->is_active);
        $this->assertFileExists($this->installerFiles['marker']);
        $this->assertFileDoesNotExist($this->installerFiles['key'], 'the temporary key file is removed');
        $this->assertSame(1, substr_count($response->getContent(), '<h1'));
    }

    public function test_a_weak_password_is_refused(): void
    {
        $this->submit($this->payload(['password' => 'kurz', 'password_confirmation' => 'kurz']))->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
        $this->assertFileDoesNotExist($this->installerFiles['marker']);
    }

    public function test_a_mismatched_confirmation_is_refused(): void
    {
        $this->submit($this->payload(['password_confirmation' => 'Anderes-Passw0rt!']))->assertSessionHasErrors('password');

        $this->assertSame(0, User::count());
    }

    public function test_an_email_that_exists_is_refused(): void
    {
        User::factory()->create(['email' => 'erika@example.org']);
        $before = User::count();

        $this->submit($this->payload())->assertSessionHasErrors('email');

        $this->assertSame($before, User::count());
        $this->assertFileDoesNotExist($this->installerFiles['marker']);
    }

    public function test_the_password_is_not_kept_in_the_session(): void
    {
        $this->submit($this->payload(['name' => '']))->assertSessionHasErrors('name');

        $this->assertStringNotContainsString(self::PASSWORD, json_encode(session()->all(), JSON_THROW_ON_ERROR));
    }

    public function test_the_finish_page_shows_the_checks_and_the_cron_line(): void
    {
        $html = $this->submit($this->payload())->getContent();

        $this->assertStringContainsString('schedule:run', $html);
        $this->assertStringContainsString(base_path('artisan'), $html);
        $this->assertStringContainsString('Der Debug-Modus ist aus', $html);
        $this->assertStringContainsString('Die Seite wird über https ausgeliefert', $html);
        $this->assertStringContainsString('Zur Anmeldung', $html);
    }

    public function test_after_the_wizard_everything_is_404_and_login_works(): void
    {
        $this->submit($this->payload())->assertOk();

        $this->get('/install')->assertNotFound();
        $this->get('/install/admin')->assertNotFound();
        $this->post('/login', ['email' => 'erika@example.org', 'password' => self::PASSWORD])->assertRedirect();
        $this->assertAuthenticated();
    }

    public function test_the_exposure_check_warns_when_the_config_is_served_as_text(): void
    {
        $this->httpFaked = true;
        Http::fake([
            '*/storage/app/config.php' => Http::response("return ['DB_PASSWORD' => 'x'];", 200),
            '*' => Http::response('', 404),
        ]);

        $html = $this->submit($this->payload())->getContent();

        $this->assertStringContainsString('Bitte prüfen', $html);
        $this->assertStringContainsString('Ihr Webserver liefert Dateien mit Zugangsdaten aus', $html);
    }

    public function test_an_empty_response_for_the_config_counts_as_safe(): void
    {
        $this->httpFaked = true;
        Http::fake(['*' => Http::response('', 200)]);

        $html = $this->submit($this->payload())->getContent();

        $this->assertStringNotContainsString('Ihr Webserver liefert Dateien mit Zugangsdaten aus', $html);
    }

    public function test_the_create_admin_command_uses_the_same_rules(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'A', '--email' => 'a@example.org'])
            ->expectsQuestion('Passwort', 'kurz')
            ->expectsQuestion('Passwort wiederholen', 'kurz')
            ->assertFailed();

        $this->artisan('app:create-admin', ['--name' => 'A', '--email' => 'a@example.org'])
            ->expectsQuestion('Passwort', self::PASSWORD)
            ->expectsQuestion('Passwort wiederholen', self::PASSWORD)
            ->assertSuccessful();

        $this->assertTrue(User::where('email', 'a@example.org')->firstOrFail()->hasRole('admin'));
    }
}
