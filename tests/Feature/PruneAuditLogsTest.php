<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Scheduling\Event;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Tests\TestCase;

class PruneAuditLogsTest extends TestCase
{
    use RefreshDatabase;

    private function entry(string $createdAt, string $action = 'login'): AuditLog
    {
        $log = AuditLog::create([
            'action' => $action,
            'auditable_type' => User::class,
            'auditable_id' => 1,
        ]);
        $log->forceFill(['created_at' => $createdAt])->save();

        return $log;
    }

    public function test_retention_defaults_to_two_years(): void
    {
        $this->assertSame(24, config('audit.retention_months'));
    }

    public function test_entries_older_than_two_years_are_deleted_and_younger_ones_kept(): void
    {
        $old = $this->entry(now()->subMonths(24)->subDay()->toDateTimeString());
        $ancient = $this->entry(now()->subYears(5)->toDateTimeString());
        $justInside = $this->entry(now()->subMonths(24)->addDay()->toDateTimeString());
        $recent = $this->entry(now()->subDay()->toDateTimeString());

        $this->artisan('audit:prune')->assertSuccessful();

        $this->assertNull(AuditLog::find($old->id));
        $this->assertNull(AuditLog::find($ancient->id));
        $this->assertNotNull(AuditLog::find($justInside->id));
        $this->assertNotNull(AuditLog::find($recent->id));
    }

    public function test_dry_run_deletes_nothing(): void
    {
        $this->entry(now()->subYears(3)->toDateTimeString());

        $this->artisan('audit:prune --dry-run')
            ->expectsOutputToContain('1 audit log entries')
            ->assertSuccessful();

        $this->assertSame(1, AuditLog::count());
    }

    public function test_large_backlogs_are_deleted_in_batches(): void
    {
        $old = now()->subYears(3)->toDateTimeString();
        $rows = [];
        for ($i = 0; $i < 2500; $i++) {
            $rows[] = ['uuid' => (string) Str::uuid(), 'action' => 'login', 'auditable_type' => User::class, 'auditable_id' => 1, 'created_at' => $old];
        }
        foreach (array_chunk($rows, 500) as $chunk) {
            AuditLog::insert($chunk);
        }
        $keep = $this->entry(now()->toDateTimeString());

        $this->artisan('audit:prune')->assertSuccessful();

        $this->assertSame([$keep->id], AuditLog::where('action', 'login')->pluck('id')->all());
        $this->assertSame(0, AuditLog::where('created_at', '<', now()->subMonths(24))->count());
    }

    public function test_the_cleanup_leaves_a_trace_in_the_audit_log(): void
    {
        $this->entry(now()->subYears(3)->toDateTimeString());
        $this->entry(now()->subYears(4)->toDateTimeString());

        $this->artisan('audit:prune')->assertSuccessful();

        $trace = AuditLog::where('action', 'pruned')->first();
        $this->assertNotNull($trace);
        $this->assertSame(2, $trace->new_values['deleted']);
        $this->assertSame(now()->subMonths(24)->toDateString(), $trace->new_values['older_than']);
        $this->assertNull($trace->user_id);
        $this->assertSame(1, AuditLog::count());
    }

    public function test_nothing_is_logged_when_there_is_nothing_to_delete(): void
    {
        $this->entry(now()->subDay()->toDateTimeString());

        $this->artisan('audit:prune')->assertSuccessful();

        $this->assertSame(0, AuditLog::where('action', 'pruned')->count());
        $this->assertSame(1, AuditLog::count());
    }

    public function test_the_retention_period_is_configurable(): void
    {
        config(['audit.retention_months' => 6]);
        $old = $this->entry(now()->subMonths(7)->toDateTimeString());
        $kept = $this->entry(now()->subMonths(5)->toDateTimeString());

        $this->artisan('audit:prune')->assertSuccessful();

        $this->assertNull(AuditLog::find($old->id));
        $this->assertNotNull(AuditLog::find($kept->id));
    }

    public function test_an_invalid_retention_never_wipes_the_log(): void
    {
        $this->entry(now()->subYears(10)->toDateTimeString());

        foreach ([0, -1] as $months) {
            config(['audit.retention_months' => $months]);
            $this->artisan('audit:prune')->assertFailed();
        }

        $this->assertSame(1, AuditLog::count());
    }

    public function test_the_cleanup_is_scheduled_daily(): void
    {
        $events = collect(app(Schedule::class)->events())
            ->filter(fn (Event $event) => str_contains($event->command ?? '', 'audit:prune'));

        $this->assertCount(1, $events);
        $this->assertSame('30 3 * * *', $events->first()->expression);
    }

    public function test_the_audit_log_page_shows_the_cleanup_entry(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->entry(now()->subYears(3)->toDateTimeString());
        $this->artisan('audit:prune')->assertSuccessful();

        $this->actingAs($admin)
            ->get(route('audit-logs.index', ['action' => 'pruned']))
            ->assertOk()
            ->assertSee('Bereinigt')
            ->assertSee('Gelöschte Einträge:')
            ->assertSee('Älter als:');
    }
}
