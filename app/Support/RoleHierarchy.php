<?php

namespace App\Support;

use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Prevents privilege escalation: nobody can grant or manage more than they have themselves.
 *
 * A role is "within reach" of a user when the user holds every permission of that role. The
 * administrator role contains all permissions, so only administrators can assign it or manage
 * administrator accounts. This holds for every role, including ones created later.
 */
class RoleHierarchy
{
    /**
     * @return Collection<int, string>
     */
    private static function permissionsOf(User $user): Collection
    {
        return $user->getAllPermissions()->pluck('name');
    }

    /**
     * May the actor grant all of these permissions (e.g. to a role)?
     *
     * @param  iterable<int, string>  $permissionNames
     */
    public static function mayGrantPermissions(User $actor, iterable $permissionNames): bool
    {
        return collect($permissionNames)->diff(self::permissionsOf($actor))->isEmpty();
    }

    public static function mayAssignRole(User $actor, string $roleName): bool
    {
        $role = Role::where('name', $roleName)->first();

        return $role === null || self::mayGrantPermissions($actor, $role->permissions->pluck('name'));
    }

    /**
     * May the actor change or delete the target's account (e-mail, password, role, status)?
     */
    public static function mayManage(User $actor, User $target): bool
    {
        return $actor->is($target) || self::mayGrantPermissions($actor, self::permissionsOf($target));
    }

    /**
     * Is this account the only active administrator left?
     */
    public static function isLastActiveAdmin(User $user): bool
    {
        if (! $user->is_active || ! $user->hasRole('admin')) {
            return false;
        }

        return ! User::role('admin')->where('is_active', true)->whereKeyNot($user->getKey())->exists();
    }
}
