<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Installation;
use App\Update\ExitHandler;
use App\Update\UpdateService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Testing\TestResponse;
use Tests\Concerns\BuildsReleasePackages;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class SystemUpdatePagesTest extends TestCase
{
    use BuildsReleasePackages;
    use CreatesBillingData;
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
        $this->setUpReleaseEnvironment('1.0.0');
        $this->admin = $this->userWithRole('admin');

        // The CLI upload limit is small; the requirement itself is not what these tests are about
        config(['release.min_upload_bytes' => 0]);
        Artisan::shouldReceive('call')->andReturn(0);
        $this->app->bind(ExitHandler::class, fn () => new class implements ExitHandler
        {
            public function redirectAndExit(string $url): void {}
        });
    }

    protected function tearDown(): void
    {
        $this->tearDownReleaseEnvironment();

        parent::tearDown();
    }

    private function upload(string $zipPath): TestResponse
    {
        return $this->actingAs($this->admin)->post(route('system-update.upload'), [
            'package' => new UploadedFile($zipPath, 'fossmema.zip', 'application/zip', null, true),
        ]);
    }

    public function test_only_administrators_reach_the_update_pages(): void
    {
        $this->get(route('system-update.index'))->assertRedirect(route('login'));

        foreach (['board', 'department_head', 'readonly'] as $role) {
            $user = $this->userWithRole($role);
            $this->actingAs($user)->get(route('system-update.index'))->assertForbidden();
            $this->actingAs($user)->post(route('system-update.upload'))->assertForbidden();
            $this->actingAs($user)->get(route('update.finish'))->assertForbidden();
        }

        $this->actingAs($this->admin)->get(route('system-update.index'))->assertOk()
            ->assertSee('System-Update')->assertSee('Installierte Version')->assertSee('1.0.0');
    }

    public function test_the_page_lists_the_requirements_and_the_upload_form_in_a_release_installation(): void
    {
        $this->actingAs($this->admin)->get(route('system-update.index'))
            ->assertSee('Voraussetzungen')->assertSee('Release-Installation')->assertSee('Hochladen und prüfen');
    }

    public function test_a_development_checkout_gets_no_upload_form(): void
    {
        file_put_contents(config('release.update_root').'/VERSION', "dev\n");

        $this->actingAs($this->admin)->get(route('system-update.index'))
            ->assertSee('Entwicklungsumgebung')->assertDontSee('Hochladen und prüfen');
    }

    public function test_a_valid_package_leads_to_the_preview(): void
    {
        $response = $this->upload($this->releaseZip('1.1.0'));

        $candidate = glob(config('release.update_dir').'/*', GLOB_ONLYDIR)[0];
        $response->assertRedirect(route('system-update.preview', basename($candidate)));

        $this->actingAs($this->admin)->get(route('system-update.preview', basename($candidate)))
            ->assertOk()->assertSee('1.0.0')->assertSee('1.1.0')
            ->assertSee('Ich habe eine Datenbanksicherung erstellt')->assertSee('data-confirm-variant="danger"', false);
    }

    public function test_a_tampered_package_shows_the_error_and_leaves_nothing_behind(): void
    {
        $zip = $this->releaseZip('1.1.0', tamper: fn (string $dir) => file_put_contents($dir.'/app/file.txt', 'backdoor'));

        $this->upload($zip)->assertRedirect(route('system-update.index'));

        $this->actingAs($this->admin)->get(route('system-update.index'))->assertSee('nicht vertrauenswürdig');
        $this->assertSame([], glob(config('release.update_dir').'/*') ?: []);
    }

    public function test_an_upload_that_is_not_a_zip_is_refused_by_the_form(): void
    {
        file_put_contents($this->updateBase.'/notes.txt', 'x');

        $this->actingAs($this->admin)->post(route('system-update.upload'), [
            'package' => new UploadedFile($this->updateBase.'/notes.txt', 'notes.txt', 'text/plain', null, true),
        ])->assertSessionHasErrors('package');
    }

    public function test_applying_needs_the_backup_confirmation(): void
    {
        $candidate = app(UpdateService::class)->prepare($this->releaseZip('1.1.0'));

        $this->actingAs($this->admin)->post(route('system-update.apply', $candidate->id))->assertSessionHasErrors('backup_confirmed');

        $this->assertSame("1.0.0\n", file_get_contents(config('release.update_root').'/VERSION'));
    }

    public function test_applying_swaps_the_code_and_leads_to_the_finish_page(): void
    {
        $candidate = app(UpdateService::class)->prepare($this->releaseZip('1.1.0'));

        $this->actingAs($this->admin)->post(route('system-update.apply', $candidate->id), ['backup_confirmed' => '1'])
            ->assertRedirect(route('update.finish'));

        $this->assertSame("1.1.0\n", file_get_contents(config('release.update_root').'/VERSION'));
    }

    public function test_the_finish_page_shows_the_versions_and_completes_the_update(): void
    {
        file_put_contents(config('release.update_root').'/VERSION', "1.1.0\n");

        $this->actingAs($this->admin)->get(route('update.finish'))->assertOk()->assertSee('1.1.0')->assertSee('Update abschließen');
        $this->actingAs($this->admin)->post(route('update.finish.run'))->assertRedirect(route('dashboard'));

        $this->assertSame('1.1.0', Installation::version());
        $this->actingAs($this->admin)->get(route('update.finish'))->assertRedirect(route('dashboard'));
    }

    public function test_a_candidate_can_be_discarded(): void
    {
        $candidate = app(UpdateService::class)->prepare($this->releaseZip('1.1.0'));

        $this->actingAs($this->admin)->delete(route('system-update.discard', $candidate->id))->assertRedirect(route('system-update.index'));

        $this->assertNull(app(UpdateService::class)->candidate($candidate->id));
    }

    public function test_an_unknown_candidate_leads_back_to_the_upload(): void
    {
        $this->actingAs($this->admin)->get(route('system-update.preview', str_repeat('a', 32)))
            ->assertRedirect(route('system-update.index'));
    }

    public function test_pending_update_leads_admins_to_the_finish_page_and_others_to_a_notice(): void
    {
        config(['installer.enabled' => true]);
        file_put_contents(config('release.update_root').'/VERSION', "1.1.0\n");

        $this->get(route('login'))->assertOk();
        $this->actingAs($this->admin)->get(route('dashboard'))->assertRedirect(route('update.finish'));
        $this->actingAs($this->admin)->get(route('update.finish'))->assertOk();
        $this->actingAs($this->userWithRole('board'))->get(route('dashboard'))->assertStatus(503);
    }

    public function test_a_signed_in_admin_is_found_by_the_pending_check_through_the_real_session(): void
    {
        config(['installer.enabled' => true]);
        file_put_contents(config('release.update_root').'/VERSION', "1.1.0\n");

        $this->post(route('login'), ['email' => $this->admin->email, 'password' => 'password'])->assertRedirect();

        // No actingAs here: the middleware has to see the user from the session, so it must run after StartSession
        $this->get(route('dashboard'))->assertRedirect(route('update.finish'));
    }

    public function test_nothing_is_pending_when_versions_match(): void
    {
        config(['installer.enabled' => true]);

        $this->actingAs($this->admin)->get(route('dashboard'))->assertOk();
    }
}
