<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CheckSecurityCommandTest extends TestCase
{
    use RefreshDatabase;

    private function secureConfig(): void
    {
        $this->app['env'] = 'production';
        config([
            'app.debug' => false,
            'app.key' => 'base64:'.base64_encode(str_repeat('a', 32)),
            'app.url' => 'https://mitglieder.example.org',
            'session.secure' => true,
            'session.http_only' => true,
            'session.same_site' => 'lax',
            'mail.default' => 'smtp',
        ]);
    }

    public function test_a_hardened_installation_passes(): void
    {
        $this->secureConfig();

        $this->artisan('app:security-check')->expectsOutputToContain('All checks passed.')->assertSuccessful();
    }

    public function test_debug_mode_insecure_cookies_and_http_fail(): void
    {
        $this->secureConfig();
        config(['app.debug' => true, 'session.secure' => null, 'app.url' => 'http://localhost']);

        $this->artisan('app:security-check')
            ->expectsOutputToContain('APP_DEBUG is off')
            ->expectsOutputToContain('Session cookie is sent over https only')
            ->expectsOutputToContain('APP_URL uses https')
            ->assertFailed();
    }

    public function test_the_development_admin_is_reported(): void
    {
        $this->secureConfig();
        User::factory()->create(['email' => 'admin@fossmema.local']);

        $this->artisan('app:security-check')->expectsOutputToContain('No development admin account')->assertFailed();
    }

    public function test_the_log_mailer_is_reported_unless_smtp_is_set_in_the_settings(): void
    {
        $this->secureConfig();
        config(['mail.default' => 'log']);

        $this->artisan('app:security-check')->expectsOutputToContain('Mail is really sent')->assertFailed();
    }
}
