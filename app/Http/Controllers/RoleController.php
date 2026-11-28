<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Permission;
use App\Models\Role;
use App\Support\RoleHierarchy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount('users', 'permissions')->orderBy('name')->get();

        return view('roles.index', compact('roles'));
    }

    /**
     * Read-only view of what a role may do (for users who may see but not change roles).
     */
    public function show(Role $role): View
    {
        $permissions = Permission::orderBy('group_name')->orderBy('id')->get()->groupBy('group_name');
        $rolePermissions = $role->permissions->pluck('name')->all();

        return view('roles.show', compact('role', 'permissions', 'rolePermissions'));
    }

    public function edit(Role $role): View|RedirectResponse
    {
        if ($role->name === 'admin') {
            return $this->adminRoleLocked();
        }

        $permissions = Permission::orderBy('group_name')->orderBy('id')->get()->groupBy('group_name');
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        $ownPermissions = $this->actor()->getAllPermissions()->pluck('name')->all();

        return view('roles.edit', compact('role', 'permissions', 'rolePermissions', 'ownPermissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'admin') {
            return $this->adminRoleLocked();
        }

        $validated = $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $before = $role->permissions->pluck('name')->all();

        // Nobody can hand out permissions they do not have themselves (e.g. to their own role)
        $added = array_diff($validated['permissions'] ?? [], $before);
        if (! RoleHierarchy::mayGrantPermissions($this->actor($request), $added)) {
            return back()->withInput()->withErrors([
                'permissions' => 'Sie können nur Rechte vergeben, die Sie selbst besitzen.',
            ]);
        }

        $role->syncPermissions($validated['permissions'] ?? []);

        $after = $role->load('permissions')->permissions->pluck('name')->all();

        // The audit log keeps the readable permission names as a snapshot of what was granted
        if (array_diff($before, $after) || array_diff($after, $before)) {
            AuditLog::record(AuditAction::Updated, $role, ['permissions' => $this->permissionLabels($before)], ['permissions' => $this->permissionLabels($after)]);
        }

        return redirect()->route('roles.index')
            ->with('success', 'Rolle "'.$role->name.'" wurde aktualisiert.');
    }

    /**
     * The administrator role always has all permissions; changing it could lock everyone out.
     */
    private function adminRoleLocked(): RedirectResponse
    {
        return redirect()->route('roles.index')
            ->with('error', 'Die Administrator-Rolle hat immer alle Rechte und kann nicht geändert werden.');
    }

    /**
     * @param  array<int, string>  $names
     * @return array<int, string>
     */
    private function permissionLabels(array $names): array
    {
        $labels = Permission::whereIn('name', $names)->pluck('display_name', 'name');

        return collect($names)->map(fn ($name) => $labels[$name] ?? $name)->sort()->values()->all();
    }
}
