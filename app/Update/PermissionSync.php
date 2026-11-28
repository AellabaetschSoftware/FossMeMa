<?php

namespace App\Update;

use App\Models\Permission;
use App\Models\Role;
use Database\Seeders\RolesAndPermissionsSeeder;
use Spatie\Permission\PermissionRegistrar;

/**
 * Brings the permissions of a newer version into an existing installation without touching what the
 * administrators edited: missing permissions are created and given to the admin role, nothing else changes.
 */
class PermissionSync
{
    public static function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        foreach (RolesAndPermissionsSeeder::permissionDefinitions() as $definition) {
            Permission::firstOrCreate(
                ['name' => $definition['name'], 'guard_name' => 'web'],
                ['display_name' => $definition['display_name'], 'group_name' => $definition['group_name']]
            );
        }

        Role::where('name', 'admin')->first()?->syncPermissions(Permission::all());

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
