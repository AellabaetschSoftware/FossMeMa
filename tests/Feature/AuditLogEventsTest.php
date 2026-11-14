<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\BillingRun;
use App\Models\SepaExport;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AuditLogEventsTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_is_logged_and_updates_last_login(): void
    {
        $user = User::factory()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('dashboard', absolute: false));

        $log = AuditLog::where('action', 'login')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(User::class, $log->auditable_type);
        $this->assertSame($user->id, $log->auditable_id);

        $user->refresh();
        $this->assertNotNull($user->last_login_at);
        $this->assertSame('127.0.0.1', $user->last_login_ip);

        // Session bookkeeping must not create "updated" entries
        $this->assertSame(0, AuditLog::where('action', 'updated')->count());
    }

    public function test_failed_login_for_known_account_is_logged_without_password(): void
    {
        $user = User::factory()->create();
        AuditLog::query()->delete();

        $this->post('/login', ['email' => $user->email, 'password' => 'wrong-password']);

        $log = AuditLog::where('action', 'login_failed')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->user_id);
        $this->assertSame(User::class, $log->auditable_type);
        $this->assertSame($user->id, $log->auditable_id);
        $this->assertSame(['email' => $user->email], $log->new_values);
        $this->assertStringNotContainsString('wrong-password', json_encode($log->getAttributes()));
        $this->assertSame(0, AuditLog::where('action', 'login')->count());
    }

    public function test_failed_login_for_unknown_account_is_logged(): void
    {
        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever']);

        $log = AuditLog::where('action', 'login_failed')->first();
        $this->assertNotNull($log);
        $this->assertNull($log->auditable_id);
        $this->assertSame(['email' => 'nobody@example.com'], $log->new_values);
    }

    public function test_failed_logins_are_shown_in_the_audit_log_page(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        $this->post('/login', ['email' => 'nobody@example.com', 'password' => 'whatever']);
        auth()->logout();

        $this->actingAs($admin)
            ->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Anmeldung fehlgeschlagen')
            ->assertSee('Nicht angemeldet')
            ->assertSee('nobody@example.com');
    }

    public function test_logout_is_logged(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->post('/logout')->assertRedirect('/');

        $log = AuditLog::where('action', 'logout')->first();
        $this->assertNotNull($log);
        $this->assertSame($user->id, $log->user_id);
    }

    public function test_dark_mode_toggle_is_not_logged(): void
    {
        $user = User::factory()->create();
        AuditLog::query()->delete();

        $this->actingAs($user)->post(route('dark-mode.toggle'))->assertRedirect();

        $this->assertTrue($user->fresh()->dark_mode);
        $this->assertSame(0, AuditLog::count());
    }

    public function test_other_user_changes_are_still_logged(): void
    {
        $user = User::factory()->create();
        AuditLog::query()->delete();

        $this->actingAs($user);
        $user->update(['name' => 'New Name', 'dark_mode' => true]);

        $log = AuditLog::where('action', 'updated')->first();
        $this->assertNotNull($log);
        $this->assertSame(['name' => 'New Name'], $log->new_values);
    }

    public function test_sepa_download_is_logged_as_export(): void
    {
        Storage::fake('local');
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('admin');

        $run = BillingRun::forceCreate([
            'name' => 'Run',
            'billing_cycle' => 'yearly',
            'period_from' => '2026-01-01',
            'period_to' => '2026-12-31',
            'due_date' => '2026-02-01',
            'created_by' => $user->id,
        ]);

        Storage::disk('local')->put('sepa/test.xml', '<xml/>');
        $export = SepaExport::forceCreate([
            'billing_run_id' => $run->id,
            'message_id' => 'MSG1',
            'file_name' => 'test.xml',
            'file_path' => 'sepa/test.xml',
            'collection_date' => '2026-02-01',
            'total_amount' => 10,
            'transaction_count' => 1,
            'created_by' => $user->id,
        ]);
        AuditLog::query()->delete();

        $this->actingAs($user)->get(route('sepa-exports.download', $export))->assertOk();

        $log = AuditLog::where('action', 'exported')->first();
        $this->assertNotNull($log);
        $this->assertSame(SepaExport::class, $log->auditable_type);
        $this->assertSame($export->id, $log->auditable_id);
        $this->assertSame($user->id, $log->user_id);
    }

    public function test_cleanup_migration_removes_only_pure_noise_entries(): void
    {
        $user = User::factory()->create();

        $noise = AuditLog::create([
            'user_id' => $user->id, 'action' => 'updated',
            'auditable_type' => User::class, 'auditable_id' => $user->id,
            'old_values' => ['dark_mode' => false], 'new_values' => ['dark_mode' => true],
        ]);
        $mixed = AuditLog::create([
            'user_id' => $user->id, 'action' => 'updated',
            'auditable_type' => User::class, 'auditable_id' => $user->id,
            'old_values' => ['name' => 'A', 'dark_mode' => false], 'new_values' => ['name' => 'B', 'dark_mode' => true],
        ]);
        $other = AuditLog::create([
            'user_id' => $user->id, 'action' => 'updated',
            'auditable_type' => BillingRun::class, 'auditable_id' => 1,
            'old_values' => ['dark_mode' => false], 'new_values' => ['dark_mode' => true],
        ]);

        (require database_path('migrations/2026_11_14_000004_remove_noise_from_audit_logs.php'))->up();

        $this->assertNull(AuditLog::find($noise->id));
        $this->assertNotNull(AuditLog::find($mixed->id));
        $this->assertNotNull(AuditLog::find($other->id));
    }
}
