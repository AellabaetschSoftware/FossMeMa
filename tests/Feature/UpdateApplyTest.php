<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\Installation;
use App\Update\ExitHandler;
use App\Update\Swapper;
use App\Update\UpdateException;
use App\Update\UpdateService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Tests\Concerns\BuildsReleasePackages;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class RecordingExit implements ExitHandler
{
    /** @var array<int, string> */
    public array $urls = [];

    public function redirectAndExit(string $url): void
    {
        $this->urls[] = $url;
    }
}

class UpdateApplyTest extends TestCase
{
    use BuildsReleasePackages;
    use CreatesBillingData;
    use RefreshDatabase;

    private RecordingExit $exit;

    /** @var array<int, array{string, array<string, mixed>}> */
    private array $artisanCalls = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
        $this->setUpReleaseEnvironment('1.0.0');
        $this->exit = new RecordingExit;

        // Maintenance mode and cache clearing must not touch the real storage of the test run
        Artisan::shouldReceive('call')->andReturnUsing(function (string $command, array $args = []) {
            $this->artisanCalls[] = [$command, $args];

            return 0;
        });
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

    private function root(): string
    {
        return config('release.update_root');
    }

    private function commands(): array
    {
        return array_column($this->artisanCalls, 0);
    }

    public function test_apply_swaps_the_code_and_redirects_through_the_maintenance_secret(): void
    {
        $candidate = $this->service()->prepare($this->releaseZip('1.1.0'));

        $this->service()->apply($candidate->id, $this->exit);

        $this->assertSame("1.1.0\n", file_get_contents($this->root().'/VERSION'));
        $this->assertSame('1.1.0 app', file_get_contents($this->root().'/app/file.txt'));
        $this->assertSame('1.0.0 app', file_get_contents(config('release.update_dir').'/previous/app/file.txt'));
        $this->assertSame('down', $this->artisanCalls[0][0]);
        $secret = $this->artisanCalls[0][1]['--secret'];
        $this->assertSame([url('/'.$secret)], $this->exit->urls);
        // The marker still names the old version until the finishing step has run
        $this->assertSame('1.0.0', Installation::version());
    }

    public function test_apply_verifies_again_and_refuses_a_package_changed_in_the_staging_area(): void
    {
        $candidate = $this->service()->prepare($this->releaseZip('1.1.0'));
        file_put_contents(config('release.update_dir').'/'.$candidate->id.'/staging/app/file.txt', 'changed after upload');

        try {
            $this->service()->apply($candidate->id, $this->exit);
            $this->fail('The update should have been refused.');
        } catch (UpdateException) {
        }

        $this->assertSame('1.0.0 app', file_get_contents($this->root().'/app/file.txt'));
        $this->assertSame([], $this->exit->urls);
        $this->assertNull($this->service()->candidate($candidate->id));
        $this->assertSame(1, AuditLog::where('action', AuditAction::SystemUpdateFailed)->count());
    }

    public function test_a_candidate_with_a_missing_part_is_refused_before_anything_changes(): void
    {
        $candidate = $this->service()->prepare($this->releaseZip('1.1.0'));
        // The second verification catches a staging area that no longer matches its manifest
        app(Swapper::class)->removeTree(config('release.update_dir').'/'.$candidate->id.'/staging/routes');
        $result = null;

        try {
            $this->service()->apply($candidate->id, $this->exit);
        } catch (UpdateException $e) {
            $result = $e;
        }

        $this->assertNotNull($result);
        $this->assertSame('1.0.0 app', file_get_contents($this->root().'/app/file.txt'));
        $this->assertSame([], $this->exit->urls);
    }

    public function test_finish_records_the_new_version_and_the_audit_entry(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);
        file_put_contents($this->root().'/VERSION', "1.1.0\n");

        $this->assertTrue($this->service()->pending());

        $this->service()->finish($this->exit, 'http://localhost/system/update');

        $this->assertSame('1.1.0', Installation::version());
        $this->assertFalse($this->service()->pending());
        $this->assertSame(['migrate', 'optimize:clear', 'up'], $this->commands());

        $log = AuditLog::where('action', AuditAction::SystemUpdated)->sole();
        $this->assertSame(['from' => '1.0.0', 'to' => '1.1.0'], $log->new_values);
        $this->assertSame($user->id, $log->user_id);
        $this->assertStringContainsString('von 1.0.0 auf 1.1.0 aktualisiert', $log->present()->summary());
    }

    public function test_finish_adds_missing_permissions_without_resetting_roles(): void
    {
        Permission::where('name', 'system.update')->delete();
        file_put_contents($this->root().'/VERSION', "1.1.0\n");

        $this->service()->finish($this->exit, 'http://localhost/x');

        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('system.update'));
    }

    public function test_a_failed_migration_after_an_applied_update_rolls_the_code_back(): void
    {
        // Real swap first (the mock records, so redo the artisan expectation to fail on migrate afterwards)
        $candidate = $this->service()->prepare($this->releaseZip('1.1.0'));
        $this->service()->apply($candidate->id, $this->exit);
        $this->exit->urls = [];

        Artisan::swap(\Mockery::mock(Kernel::class)->shouldIgnoreMissing());
        Artisan::shouldReceive('call')->with('migrate', ['--force' => true])->andThrow(new \RuntimeException('boom'));
        Artisan::shouldReceive('call')->with('up')->once()->andReturn(0);

        $this->service()->finish($this->exit, 'http://localhost/system/update');

        $this->assertSame("1.0.0\n", file_get_contents($this->root().'/VERSION'));
        $this->assertSame('1.0.0 app', file_get_contents($this->root().'/app/file.txt'));
        $this->assertSame('1.0.0', Installation::version());
        $this->assertSame(['http://localhost/system/update'], $this->exit->urls);
        $this->assertStringContainsString('zurückgenommen', (string) $this->service()->takeResult());
        $this->assertNull($this->service()->takeResult());
        $this->assertSame(1, AuditLog::where('action', AuditAction::SystemUpdateFailed)->count());
    }

    public function test_a_failed_migration_after_a_manual_update_keeps_the_code_and_reports(): void
    {
        file_put_contents($this->root().'/VERSION', "1.1.0\n");

        Artisan::swap(\Mockery::mock(Kernel::class)->shouldIgnoreMissing());
        Artisan::shouldReceive('call')->with('migrate', ['--force' => true])->andThrow(new \RuntimeException('boom'));
        Artisan::shouldReceive('call')->with('up')->andReturn(0);

        try {
            $this->service()->finish($this->exit, 'http://localhost/x');
            $this->fail('The finish should have failed.');
        } catch (UpdateException $e) {
            $this->assertStringContainsString('Datenbankmigration', $e->getMessage());
        }

        $this->assertSame("1.1.0\n", file_get_contents($this->root().'/VERSION'));
        $this->assertSame('1.0.0', Installation::version());
        $this->assertSame([], $this->exit->urls);
    }
}
