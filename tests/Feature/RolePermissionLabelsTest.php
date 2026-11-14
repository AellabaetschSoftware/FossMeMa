<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionLabelsTest extends TestCase
{
    use RefreshDatabase;

    private function adminUser(): User
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    public function test_seeder_stores_display_names_and_groups(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $this->assertSame('Vorstand', Role::findByName('board')->display_name);
        $this->assertSame('Abteilungsleiter', Role::findByName('department_head')->display_name);

        $permission = Permission::findByName('members.view');
        $this->assertSame('Mitglieder ansehen', $permission->display_name);
        $this->assertSame('Mitglieder', $permission->group_name);
    }

    public function test_role_edit_page_shows_grouped_permission_labels(): void
    {
        $user = $this->adminUser();
        $role = Role::findByName('board');

        $this->actingAs($user)
            ->get(route('roles.edit', $role))
            ->assertOk()
            ->assertSee('Berechtigungen: Vorstand')
            ->assertSee('Mitglieder ansehen')
            ->assertDontSee('Sonstige');
    }

    public function test_role_index_shows_role_labels(): void
    {
        $user = $this->adminUser();

        $this->actingAs($user)
            ->get(route('roles.index'))
            ->assertOk()
            ->assertSee('Abteilungsleiter')
            ->assertSee('Nur Lesen');
    }
}
