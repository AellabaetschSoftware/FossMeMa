<?php

namespace Tests\Feature;

use App\Models\CorrespondenceLog;
use App\Models\Role;
use App\Models\Template;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * Users who may only look must see read-only pages: no editable fields, no buttons or links that end in a 403.
 */
class ReadOnlyViewsTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    private function userWith(string ...$permissions): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo($permissions);

        return $user;
    }

    // ---- settings -------------------------------------------------------------------------------

    public function test_settings_are_read_only_without_the_edit_permission(): void
    {
        $this->actingAs($this->userWith('settings.view'))->get(route('settings.edit'))
            ->assertOk()
            ->assertSee('<fieldset disabled', false)
            ->assertSee('nur Leserechte')
            ->assertDontSee('Speichern');
    }

    public function test_settings_are_editable_with_the_edit_permission(): void
    {
        $this->actingAs($this->userWith('settings.view', 'settings.edit'))->get(route('settings.edit'))
            ->assertOk()
            ->assertDontSee('<fieldset disabled', false)
            ->assertDontSee('nur Leserechte')
            ->assertSee('Speichern');
    }

    public function test_view_only_users_still_cannot_save_settings(): void
    {
        $this->actingAs($this->userWith('settings.view'))->put(route('settings.update'), [])->assertForbidden();
    }

    // ---- roles ---------------------------------------------------------------------------------

    public function test_a_view_only_user_sees_roles_without_edit_links(): void
    {
        $viewer = $this->userWith('users.view');
        $board = Role::findByName('board');

        $this->actingAs($viewer)->get(route('roles.index'))
            ->assertOk()
            ->assertSee(route('roles.show', $board))
            ->assertDontSee(route('roles.edit', $board))
            ->assertDontSee('Bearbeiten');

        $this->actingAs($viewer)->get(route('roles.edit', $board))->assertForbidden();
    }

    public function test_the_role_page_shows_what_a_role_may_do_read_only(): void
    {
        $viewer = $this->userWith('users.view');
        $board = Role::findByName('board');

        $response = $this->actingAs($viewer)->get(route('roles.show', $board))->assertOk();

        $response->assertSee('Vorstand');
        $response->assertSee('Erlaubt:');
        $response->assertSee('Nicht erlaubt:');
        $response->assertDontSee('name="permissions[]"', false);
        $response->assertDontSee('type="checkbox"', false);
        $response->assertDontSee(route('roles.edit', $board));
    }

    public function test_the_role_page_needs_the_view_permission(): void
    {
        $this->actingAs(User::factory()->create())->get(route('roles.show', Role::findByName('board')))->assertForbidden();
    }

    public function test_users_who_may_edit_roles_see_the_edit_links_but_not_for_the_admin_role(): void
    {
        $editor = $this->userWith('users.view', 'users.edit');
        $board = Role::findByName('board');
        $admin = Role::findByName('admin');

        $this->actingAs($editor)->get(route('roles.index'))
            ->assertSee(route('roles.edit', $board))
            ->assertDontSee(route('roles.edit', $admin));

        $this->actingAs($editor)->get(route('roles.show', $board))->assertSee(route('roles.edit', $board));
        $this->actingAs($editor)->get(route('roles.show', $admin))->assertDontSee(route('roles.edit', $admin))->assertSee('immer alle Rechte');
    }

    // ---- links to pages the viewer may not open -------------------------------------------------

    public function test_the_billing_run_only_links_to_the_club_data_for_those_who_may_edit_them(): void
    {
        // The club has no SEPA data, so the run page shows the warning
        $run = $this->billingRun(['status' => 'confirmed']);

        $this->actingAs($this->userWith('billing.view'))->get(route('billing-runs.show', $run))
            ->assertOk()
            ->assertSee('SEPA-Abrechnung nicht möglich')
            ->assertDontSee(route('club.edit'));

        $this->actingAs($this->userWith('billing.view', 'club.edit'))->get(route('billing-runs.show', $run))
            ->assertSee(route('club.edit'));
    }

    public function test_correspondence_only_links_to_the_template_for_those_who_may_view_templates(): void
    {
        $template = Template::forceCreate(['name' => 'Willkommen', 'type' => 'email', 'category' => 'welcome', 'subject' => 'Hallo', 'body' => '<p>Hi</p>', 'is_default' => false, 'is_active' => true]);
        $log = CorrespondenceLog::forceCreate(['template_id' => $template->id, 'type' => 'email', 'subject' => 'Hallo', 'body_snapshot' => '<p>Hi</p>', 'recipient_count' => 0, 'status' => 'draft', 'sent_by' => User::factory()->create()->id]);

        $this->actingAs($this->userWith('correspondence.view'))->get(route('correspondence.show', $log))
            ->assertOk()
            ->assertSee('Willkommen')
            ->assertDontSee(route('templates.show', $template));

        $this->actingAs($this->userWith('correspondence.view', 'templates.view'))->get(route('correspondence.show', $log))
            ->assertSee(route('templates.show', $template));
    }
}
