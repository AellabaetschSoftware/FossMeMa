<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Providers\AppServiceProvider;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SettingControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SettingsSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    /**
     * Submit every setting with its current value, overriding the given ones.
     *
     * @param  array<string, mixed>  $overrides  keyed by "group.key"
     * @return array<string, array<string, mixed>>
     */
    private function payload(array $overrides = []): array
    {
        $settings = [];
        foreach (Setting::all() as $setting) {
            $settings[$setting->setting_group][$setting->key] = match ($setting->type) {
                'encrypted' => '',
                'boolean' => $setting->castValue() ? '1' : '0',
                default => $setting->value,
            };
        }
        foreach ($overrides as $path => $value) {
            [$group, $key] = explode('.', $path);
            $settings[$group][$key] = $value;
        }

        return ['settings' => $settings];
    }

    public function test_seeder_creates_mail_and_template_settings(): void
    {
        $this->assertNotNull(Setting::where('setting_group', 'mail')->where('key', 'smtp_host')->first());
        $this->assertSame(25, Setting::get('template', 'letter_margin_top'));
        $this->assertNotNull(Setting::where('setting_group', 'app')->where('key', 'app_url')->first());
    }

    public function test_seeder_does_not_overwrite_existing_values(): void
    {
        Setting::set('template', 'letter_font_size', '14', 'integer');

        $this->seed(SettingsSeeder::class);

        $this->assertSame(14, Setting::get('template', 'letter_font_size'));
    }

    public function test_readonly_user_cannot_open_settings(): void
    {
        $this->actingAs($this->userWithRole('readonly'))
            ->get(route('settings.edit'))
            ->assertForbidden();
    }

    public function test_admin_can_view_settings(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('E-Mail (SMTP)')
            ->assertSee('Briefvorlagen (PDF)');
    }

    public function test_admin_can_update_settings(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('settings.update'), $this->payload([
                'mail.smtp_host' => 'mail.example.de',
                'template.letter_margin_top' => '30',
                'sepa.batch_booking' => '0',
            ]))
            ->assertRedirect(route('settings.edit'));

        $this->assertSame('mail.example.de', Setting::get('mail', 'smtp_host'));
        $this->assertSame(30, Setting::get('template', 'letter_margin_top'));
        $this->assertFalse(Setting::get('sepa', 'batch_booking'));
    }

    public function test_user_without_edit_permission_cannot_update(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('settings.view');

        $this->actingAs($user)
            ->put(route('settings.update'), $this->payload(['mail.smtp_host' => 'x.example.de']))
            ->assertForbidden();

        $this->assertSame('', Setting::get('mail', 'smtp_host'));
    }

    public function test_smtp_password_is_stored_encrypted_and_blank_keeps_it(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->put(route('settings.update'), $this->payload(['mail.smtp_password' => 'secret-pw']));

        $this->assertSame('secret-pw', Setting::get('mail', 'smtp_password'));
        $this->assertNotSame('secret-pw', Setting::where('key', 'smtp_password')->value('value'));

        $this->actingAs($admin)->put(route('settings.update'), $this->payload(['mail.smtp_password' => '']));

        $this->assertSame('secret-pw', Setting::get('mail', 'smtp_password'));
    }

    public function test_invalid_values_are_rejected(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->put(route('settings.update'), $this->payload([
                'billing.invoice_number_format' => 'RE-{YEAR}',
                'mail.mail_from_address' => 'not-an-email',
                'template.letter_paper_format' => 'B7',
            ]))
            ->assertSessionHasErrors([
                'settings.billing.invoice_number_format',
                'settings.mail.mail_from_address',
                'settings.template.letter_paper_format',
            ]);
    }

    public function test_smtp_settings_override_mail_configuration(): void
    {
        Setting::set('mail', 'smtp_host', 'smtp.example.de');
        Setting::set('mail', 'smtp_port', '465', 'integer');
        Setting::set('mail', 'smtp_encryption', 'ssl');
        Setting::set('mail', 'mail_from_address', 'verein@example.de');

        // Re-apply settings on the booted application
        $provider = new AppServiceProvider($this->app);
        $provider->boot();

        $this->assertSame('smtp', config('mail.default'));
        $this->assertSame('smtp.example.de', config('mail.mailers.smtp.host'));
        $this->assertSame('smtps', config('mail.mailers.smtp.scheme'));
        $this->assertSame('verein@example.de', config('mail.from.address'));
    }

    public function test_validation_errors_are_german_and_name_the_field_by_its_label(): void
    {
        $response = $this->actingAs($this->userWithRole('admin'))
            ->from(route('settings.edit'))
            ->put(route('settings.update'), $this->payload(['mail.mail_from_address' => 'not-an-email']));

        $response->assertSessionHasErrors('settings.mail.mail_from_address');
        $message = session('errors')->first('settings.mail.mail_from_address');
        $this->assertStringContainsString('Absenderadresse', $message);
        $this->assertStringContainsString('gültige E-Mail-Adresse', $message);
    }
}
