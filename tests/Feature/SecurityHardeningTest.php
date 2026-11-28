<?php

namespace Tests\Feature;

use App\Enums\BillingRunStatus;
use App\Models\BillingRun;
use App\Models\Invoice;
use App\Models\Setting;
use App\Models\User;
use App\Services\BillingService;
use App\Services\Correspondence\PlaceholderResolver;
use App\Services\SepaXmlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Regression tests for the findings of the security review (OWASP): injection, default credentials,
 * concurrent state changes, least privilege for the SEPA file and secrets in the cache.
 */
class SecurityHardeningTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private const XSS = '<img src=x onerror=alert(1)>';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seedBaseData();
    }

    // ---- A03: placeholders must not inject HTML ---------------------------------------------

    public function test_member_data_is_escaped_in_html_texts(): void
    {
        $member = $this->member(null, ['first_name' => self::XSS, 'last_name' => 'Müller & Söhne']);

        $html = app(PlaceholderResolver::class)->replace('<p>{{mitglied.vorname}} {{mitglied.nachname}}</p>', $member->fresh());

        $this->assertStringNotContainsString('<img', $html);
        $this->assertStringContainsString('&lt;img src=x onerror=alert(1)&gt;', $html);
        $this->assertStringContainsString('Müller &amp; Söhne', $html);
    }

    public function test_club_data_is_escaped_too(): void
    {
        $this->completeClub()->update(['website' => '"><script>alert(1)</script>']);
        $member = $this->member();

        $html = app(PlaceholderResolver::class)->replace('<a>{{verein.homepage}}</a>', $member->fresh());

        $this->assertStringNotContainsString('<script>', $html);
    }

    public function test_plain_text_such_as_the_subject_is_not_html_escaped_but_cannot_add_headers(): void
    {
        $member = $this->member(null, ['last_name' => "Meier & Co\r\nBcc: evil@example.org"]);

        $subject = app(PlaceholderResolver::class)->replace('Brief an {{mitglied.nachname}}', $member->fresh(), html: false);

        $this->assertStringContainsString('Meier & Co', $subject);
        $this->assertStringNotContainsString("\n", $subject);
        $this->assertStringNotContainsString("\r", $subject);
    }

    public function test_the_preview_neither_runs_member_data_nor_the_typed_text_as_html(): void
    {
        $member = $this->member(null, ['first_name' => self::XSS]);
        $user = $this->userWithRole('board');

        $response = $this->actingAs($user)->post(route('correspondence.preview'), [
            'body' => '<p>Hallo {{mitglied.vorname}}</p><script>alert(2)</script><p onclick="alert(3)">Text</p>',
            'subject' => 'Betreff {{mitglied.vorname}}',
            'member_id' => $member->id,
        ])->assertOk();

        $response->assertDontSee('<img src=x', false);
        $response->assertDontSee('<script>alert(2)', false);
        $response->assertDontSee('onclick="alert(3)"', false);
        $response->assertSee('Text');
    }

    public function test_every_member_status_has_a_readable_label_in_letters(): void
    {
        $resolver = app(PlaceholderResolver::class);

        foreach (['active' => 'Aktiv', 'passive' => 'Passiv', 'exited' => 'Ausgetreten', 'deceased' => 'Verstorben'] as $status => $label) {
            $member = $this->member(null, ['status' => $status]);

            $this->assertSame($label, $resolver->replace('{{mitglied.status}}', $member->fresh()));
        }
    }

    // ---- A07: no default credentials in production ------------------------------------------

    public function test_the_create_admin_command_creates_an_active_admin_with_a_hashed_password(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'Erika Vorsitz', '--email' => 'erika@example.org'])
            ->expectsQuestion('Passwort', 'Ein-sicheres-Passwort-2026')
            ->expectsQuestion('Passwort wiederholen', 'Ein-sicheres-Passwort-2026')
            ->assertSuccessful();

        $user = User::where('email', 'erika@example.org')->firstOrFail();
        $this->assertTrue($user->hasRole('admin'));
        $this->assertTrue($user->is_active);
        $this->assertTrue(Hash::check('Ein-sicheres-Passwort-2026', $user->password));
    }

    public function test_the_create_admin_command_rejects_weak_passwords_and_duplicates(): void
    {
        $this->artisan('app:create-admin', ['--name' => 'A', '--email' => 'a@example.org'])
            ->expectsQuestion('Passwort', 'kurz')
            ->expectsQuestion('Passwort wiederholen', 'kurz')
            ->assertFailed();

        $this->assertDatabaseMissing('users', ['email' => 'a@example.org']);

        $existing = User::factory()->create();
        $this->artisan('app:create-admin', ['--name' => 'B', '--email' => $existing->email])
            ->expectsQuestion('Passwort', 'Ein-sicheres-Passwort-2026')
            ->expectsQuestion('Passwort wiederholen', 'Ein-sicheres-Passwort-2026')
            ->assertFailed();
    }

    // ---- A04: concurrent requests must not run a billing run twice --------------------------

    public function test_a_stale_copy_of_an_executed_run_cannot_execute_it_again(): void
    {
        $this->member($this->feeStructure($this->department()));
        $run = $this->billingRun(['status' => 'confirmed']);
        $secondRequest = BillingRun::findOrFail($run->id);

        (new BillingService)->execute($run);

        // The second request still holds the status "confirmed" in memory
        $this->assertSame(BillingRunStatus::Confirmed, $secondRequest->status);
        try {
            (new BillingService)->execute($secondRequest);
            $this->fail('The run must not be executed twice.');
        } catch (\DomainException $e) {
            $this->assertStringContainsString('bestätigt', $e->getMessage());
        }

        $this->assertSame(1, Invoice::count());
    }

    public function test_status_transitions_only_succeed_from_the_expected_state(): void
    {
        $run = $this->billingRun(['status' => 'preview']);
        $stale = BillingRun::findOrFail($run->id);

        $this->assertTrue($run->transitionTo(BillingRunStatus::Confirmed, [BillingRunStatus::Preview], ['confirmed_by' => User::factory()->create()->id]));
        $this->assertFalse($stale->transitionTo(BillingRunStatus::Confirmed, [BillingRunStatus::Preview]));
        $this->assertSame(BillingRunStatus::Confirmed, $stale->status);
        $this->assertTrue($stale->transitionTo(BillingRunStatus::Cancelled, [BillingRunStatus::Draft, BillingRunStatus::Preview, BillingRunStatus::Confirmed]));
        $this->assertFalse($run->transitionTo(BillingRunStatus::Cancelled, [BillingRunStatus::Draft, BillingRunStatus::Preview, BillingRunStatus::Confirmed]));
    }

    public function test_the_execute_error_message_does_not_expose_internals(): void
    {
        $user = $this->userWithRole('board');
        $run = $this->billingRun(['status' => 'confirmed']);
        $service = \Mockery::mock(BillingService::class);
        $service->shouldReceive('execute')->andThrow(new \RuntimeException('SQLSTATE[HY000]: secret table name'));
        $this->app->instance(BillingService::class, $service);

        $this->actingAs($user)->post(route('billing-runs.execute', $run))
            ->assertSessionHas('error', fn ($message) => ! str_contains($message, 'SQLSTATE'));
    }

    // ---- A01: the SEPA file needs the export permission --------------------------------------

    public function test_the_sepa_file_can_only_be_downloaded_with_the_export_permission(): void
    {
        $this->completeClub();
        $member = $this->member($this->feeStructure($this->department()));
        $this->sepaPayment($member);
        $run = $this->billingRun(['status' => 'confirmed']);
        (new BillingService)->execute($run);
        $export = (new SepaXmlService)->generateSepaXml($run->fresh());

        $viewer = User::factory()->create();
        $viewer->givePermissionTo('billing.view');

        $this->actingAs($viewer)->get(route('sepa-exports.show', $export))->assertOk()->assertDontSee(route('sepa-exports.download', $export));
        $this->actingAs($viewer)->get(route('sepa-exports.download', $export))->assertForbidden();

        $this->actingAs($this->userWithRole('board'))->get(route('sepa-exports.download', $export))->assertOk();
    }

    // ---- A02: secrets must not be cached in clear text ---------------------------------------

    public function test_the_encrypted_smtp_password_is_not_cached_in_clear_text(): void
    {
        Setting::set('mail', 'smtp_password', 'geheimes-smtp-passwort', 'encrypted');

        $this->assertSame('geheimes-smtp-passwort', Setting::get('mail', 'smtp_password'));
        $this->assertSame('geheimes-smtp-passwort', Setting::get('mail', 'smtp_password'), 'second read comes from the cache');

        $cached = Cache::get('settings.v2.mail.smtp_password');
        $this->assertIsArray($cached);
        $this->assertStringNotContainsString('geheimes-smtp-passwort', json_encode($cached));
    }

    public function test_a_missing_setting_does_not_pin_its_default_in_the_cache(): void
    {
        $this->assertSame('Standard', Setting::get('custom', 'later', 'Standard'));

        Setting::set('custom', 'later', 'echter Wert');

        $this->assertSame('echter Wert', Setting::get('custom', 'later', 'Standard'));
        $this->assertSame('Anderer Standard', Setting::get('custom', 'other', 'Anderer Standard'));
    }

    public function test_the_migration_removes_old_clear_text_cache_entries(): void
    {
        Cache::put('settings.mail.smtp_password', 'altes-klartext-passwort');
        $this->assertTrue(Cache::has('settings.mail.smtp_password'));

        (require database_path('migrations/2026_11_28_000002_purge_plaintext_settings_cache.php'))->up();

        $this->assertFalse(Cache::has('settings.mail.smtp_password'));
    }
}
