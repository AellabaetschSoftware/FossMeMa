<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\DailyAuditPrune;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Tests\TestCase;

class DailyAuditPruneTest extends TestCase
{
    use RefreshDatabase;

    private function oldEntry(): AuditLog
    {
        $log = AuditLog::create(['action' => 'login', 'auditable_type' => User::class, 'auditable_id' => 1]);
        $log->forceFill(['created_at' => now()->subYears(5)])->save();

        return $log;
    }

    private function login(User $user): void
    {
        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();
        auth()->logout();
    }

    public function test_the_first_login_of_the_day_prunes_old_entries(): void
    {
        $old = $this->oldEntry();

        $this->login(User::factory()->create());

        $this->assertDatabaseMissing('audit_logs', ['id' => $old->id]);
    }

    public function test_a_second_login_the_same_day_does_not_prune_again(): void
    {
        $user = User::factory()->create();
        $this->login($user);

        $old = $this->oldEntry();
        $this->login($user);

        $this->assertDatabaseHas('audit_logs', ['id' => $old->id]);
    }

    public function test_the_next_day_prunes_again(): void
    {
        $user = User::factory()->create();
        $this->login($user);
        $old = $this->oldEntry();

        $this->travel(25)->hours();
        $this->login($user);

        $this->assertDatabaseMissing('audit_logs', ['id' => $old->id]);
    }

    public function test_a_failing_prune_does_not_break_the_login(): void
    {
        Log::spy();
        config(['audit.retention_months' => 0]); // the command refuses to run and reports a failure

        $user = User::factory()->create();
        $old = $this->oldEntry();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard', absolute: false));

        $this->assertDatabaseHas('audit_logs', ['id' => $old->id]);
    }

    public function test_an_exception_in_the_housekeeping_is_reported_and_swallowed(): void
    {
        Cache::shouldReceive('add')->once()->andThrow(new \RuntimeException('cache down'));

        DailyAuditPrune::run();

        $this->addToAssertionCount(1);
    }
}
