<?php

namespace Tests\Feature;

use App\Models\Permission;
use App\Models\Role;
use App\Update\PermissionSync;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class PermissionSyncTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    public function test_a_missing_permission_is_created_and_given_to_the_admin(): void
    {
        Permission::where('name', 'system.update')->delete();

        PermissionSync::run();

        $this->assertTrue(Role::findByName('admin')->hasPermissionTo('system.update'));
    }

    public function test_edited_roles_are_left_alone(): void
    {
        $board = Role::findByName('board');
        $board->revokePermissionTo('members.export');
        $board->givePermissionTo('users.view');
        $before = $board->permissions()->pluck('name')->sort()->values()->all();

        PermissionSync::run();

        $this->assertSame($before, $board->refresh()->permissions()->pluck('name')->sort()->values()->all());
    }

    public function test_it_can_run_twice(): void
    {
        $count = Permission::count();

        PermissionSync::run();
        PermissionSync::run();

        $this->assertSame($count, Permission::count());
    }
}
