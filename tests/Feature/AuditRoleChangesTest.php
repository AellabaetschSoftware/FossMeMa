<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class AuditRoleChangesTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    public function test_changing_role_permissions_is_audited_with_readable_names(): void
    {
        $admin = $this->userWithRole('admin');
        $role = Role::findByName('readonly');
        AuditLog::query()->delete();

        $this->actingAs($admin)->put(route('roles.update', $role), ['permissions' => ['members.view', 'departments.view']])->assertRedirect();

        $log = AuditLog::where('action', 'updated')->first();
        $this->assertNotNull($log);
        $this->assertSame(Role::class, $log->auditable_type);
        $this->assertSame($role->id, $log->auditable_id);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame([], $log->old_values['permissions']);
        $this->assertSame(['Abteilungen ansehen', 'Mitglieder ansehen'], $log->new_values['permissions']);
        $this->assertSame('Rolle', $log->present()->typeLabel());
    }

    public function test_the_log_shows_which_permissions_were_added_and_removed(): void
    {
        $admin = $this->userWithRole('admin');
        $role = Role::findByName('readonly');
        $role->syncPermissions(['members.view', 'departments.view']);
        AuditLog::query()->delete();

        $this->actingAs($admin)->put(route('roles.update', $role), ['permissions' => ['members.view', 'billing.view']]);

        $change = AuditLog::first()->present()->changes()[0];
        $this->assertSame('Berechtigungen', $change['label']);
        $this->assertSame(['Abrechnung ansehen'], $change['added']);
        $this->assertSame(['Abteilungen ansehen'], $change['removed']);
    }

    public function test_saving_a_role_without_changes_creates_no_entry(): void
    {
        $admin = $this->userWithRole('admin');
        $role = Role::findByName('board');
        $current = $role->permissions->pluck('name')->all();
        AuditLog::query()->delete();

        $this->actingAs($admin)->put(route('roles.update', $role), ['permissions' => $current])->assertRedirect();

        $this->assertSame(0, AuditLog::count());
    }

    public function test_creating_a_user_records_the_assigned_role(): void
    {
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->post(route('users.store'), [
            'name' => 'Neu',
            'email' => 'neu@example.com',
            'password' => 'Str0ng-Passw0rd!',
            'password_confirmation' => 'Str0ng-Passw0rd!',
            'role' => 'board',
        ])->assertRedirect();

        $user = User::where('email', 'neu@example.com')->first();
        $log = AuditLog::where('auditable_id', $user->id)->where('action', 'updated')->first();

        $this->assertNotNull($log);
        $this->assertSame(['Vorstand'], $log->new_values['roles']);
        $this->assertSame($admin->id, $log->user_id);
    }

    public function test_changing_the_role_of_a_user_is_audited(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('readonly');
        AuditLog::query()->delete();

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => $user->name,
            'email' => $user->email,
            'role' => 'board',
            'is_active' => '1',
        ])->assertRedirect();

        $log = AuditLog::where('auditable_id', $user->id)->get()->first(fn ($l) => isset($l->new_values['roles']));
        $this->assertNotNull($log);
        $this->assertSame(['Nur Lesen'], $log->old_values['roles']);
        $this->assertSame(['Vorstand'], $log->new_values['roles']);
    }

    public function test_updating_a_user_without_changing_the_role_logs_no_role_entry(): void
    {
        $admin = $this->userWithRole('admin');
        $user = $this->userWithRole('board');
        AuditLog::query()->delete();

        $this->actingAs($admin)->put(route('users.update', $user), [
            'name' => 'Anderer Name',
            'email' => $user->email,
            'role' => 'board',
            'is_active' => '1',
        ])->assertRedirect();

        $roleEntries = AuditLog::all()->filter(fn ($l) => isset($l->new_values['roles']));
        $this->assertCount(0, $roleEntries);
        $this->assertSame(1, AuditLog::where('action', 'updated')->count(), 'the name change is still logged');
    }

    public function test_role_entries_render_in_the_list_and_filter(): void
    {
        $admin = $this->userWithRole('admin');
        $role = Role::findByName('readonly');
        $this->actingAs($admin)->put(route('roles.update', $role), ['permissions' => ['members.view']]);

        $this->actingAs($admin)->get(route('audit-logs.index'))
            ->assertOk()
            ->assertSee('Rolle')
            ->assertSee('Berechtigungen:')
            ->assertSee('Mitglieder ansehen');

        $this->actingAs($admin)->get(route('audit-logs.index', ['auditable_type' => Role::class]))
            ->assertOk()
            ->assertSee('Mitglieder ansehen');
    }
}
