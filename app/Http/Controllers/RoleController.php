<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::withCount('users', 'permissions')->orderBy('name')->get();

        return view('roles.index', compact('roles'));
    }

    public function edit(Role $role): View
    {
        $permissions = Permission::orderBy('group_name')->orderBy('id')->get()->groupBy('group_name');
        $rolePermissions = $role->permissions->pluck('name')->toArray();

        return view('roles.edit', compact('role', 'permissions', 'rolePermissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        $validated = $request->validate([
            'permissions' => 'array',
            'permissions.*' => 'exists:permissions,name',
        ]);

        $before = $role->permissions->pluck('name')->all();

        $role->syncPermissions($validated['permissions'] ?? []);

        $after = $role->load('permissions')->permissions->pluck('name')->all();

        // The audit log keeps the readable permission names as a snapshot of what was granted
        if (array_diff($before, $after) || array_diff($after, $before)) {
            AuditLog::record('updated', $role, ['permissions' => $this->permissionLabels($before)], ['permissions' => $this->permissionLabels($after)]);
        }

        return redirect()->route('roles.index')
            ->with('success', 'Rolle "'.$role->name.'" wurde aktualisiert.');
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
