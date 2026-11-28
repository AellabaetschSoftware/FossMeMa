<?php

namespace App\Http\Controllers;

use App\Enums\AuditAction;
use App\Models\AuditLog;
use App\Models\Role;
use App\Models\User;
use App\Support\RoleHierarchy;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with('roles')->orderBy('name')->paginate(20);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = $this->assignableRoles();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'exists:roles,name', $this->roleWithinReach(...)],
            'is_active' => 'boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
            // The administrator chose this password, so the user has to pick their own on first login
            'must_change_password' => $request->boolean('must_change_password', true),
        ]);

        $user->assignRole($validated['role']);

        AuditLog::record(AuditAction::Updated, $user, ['roles' => []], ['roles' => [$this->roleLabel($validated['role'])]]);

        return redirect()->route('users.index')
            ->with('success', 'Benutzer wurde erstellt.');
    }

    public function edit(User $user): View
    {
        $this->authorizeManage($user);

        $roles = $this->assignableRoles();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $this->authorizeManage($user);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role' => ['required', 'exists:roles,name', $this->roleWithinReach(...)],
            'is_active' => 'boolean',
        ]);

        $isActive = $request->boolean('is_active');

        // The last administrator must stay active and keep the role, otherwise nobody could manage users anymore
        if (RoleHierarchy::isLastActiveAdmin($user) && (! $isActive || $validated['role'] !== 'admin')) {
            return redirect()->route('users.edit', $user)
                ->with('error', 'Der letzte aktive Administrator kann nicht deaktiviert oder herabgestuft werden.');
        }

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $isActive,
        ]);

        $rolesBefore = $user->roles->pluck('name')->all();
        $roleChanged = $rolesBefore !== [$validated['role']];

        if (! empty($validated['password'])) {
            $user->update([
                'password' => Hash::make($validated['password']),
                'must_change_password' => $request->boolean('must_change_password', true),
            ]);
        }

        $user->syncRoles([$validated['role']]);

        if ($roleChanged) {
            AuditLog::record(AuditAction::Updated, $user, ['roles' => array_map($this->roleLabel(...), $rolesBefore)], ['roles' => [$this->roleLabel($validated['role'])]]);
        }

        // New password, other role or deactivation: existing sessions of that user must not keep working
        if (! empty($validated['password']) || $roleChanged || ! $isActive) {
            $this->endSessionsOf($user);
        }

        return redirect()->route('users.index')
            ->with('success', 'Benutzer wurde aktualisiert.');
    }

    public function destroy(User $user): RedirectResponse
    {
        $this->authorizeManage($user);

        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')
                ->with('error', 'Sie können Ihren eigenen Account nicht löschen.');
        }

        if (RoleHierarchy::isLastActiveAdmin($user)) {
            return redirect()->route('users.index')
                ->with('error', 'Der letzte aktive Administrator kann nicht gelöscht werden.');
        }

        $user->delete();
        $this->endSessionsOf($user);

        return redirect()->route('users.index')
            ->with('success', 'Benutzer wurde gelöscht.');
    }

    /**
     * Roles the current user may hand out: only those whose permissions the user holds themselves.
     *
     * @return Collection<int, Role>
     */
    private function assignableRoles(): Collection
    {
        return Role::orderBy('name')->get()
            ->filter(fn (Role $role) => RoleHierarchy::mayAssignRole(auth()->user(), $role->name))
            ->values();
    }

    /**
     * Validation rule: the role must be one the current user may assign.
     */
    private function roleWithinReach(string $attribute, mixed $value, \Closure $fail): void
    {
        if (! RoleHierarchy::mayAssignRole(auth()->user(), (string) $value)) {
            $fail('Sie können keine Rolle vergeben, die mehr Rechte hat als Ihre eigene.');
        }
    }

    /**
     * Accounts with more permissions than the current user (e.g. administrators) are off limits.
     */
    private function authorizeManage(User $user): void
    {
        abort_unless(RoleHierarchy::mayManage(auth()->user(), $user), 403);
    }

    /**
     * Log the user out everywhere. Only possible with the database session driver; other drivers
     * rely on the EnsureUserIsActive middleware for deactivated accounts.
     */
    private function endSessionsOf(User $user): void
    {
        if (config('session.driver') === 'database' && $user->id !== auth()->id()) {
            DB::table(config('session.table', 'sessions'))->where('user_id', $user->id)->delete();
        }
    }

    private function roleLabel(string $name): string
    {
        return Role::where('name', $name)->value('display_name') ?? $name;
    }
}
