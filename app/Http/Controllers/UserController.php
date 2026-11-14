<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(): View
    {
        $users = User::with('roles')->orderBy('name')->paginate(20);

        return view('users.index', compact('users'));
    }

    public function create(): View
    {
        $roles = Role::orderBy('name')->get();

        return view('users.create', compact('roles'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users',
            'password' => ['required', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|exists:roles,name',
            'is_active' => 'boolean',
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'is_active' => $request->boolean('is_active', true),
            'email_verified_at' => now(),
        ]);

        $user->assignRole($validated['role']);

        AuditLog::record('updated', $user, ['roles' => []], ['roles' => [$this->roleLabel($validated['role'])]]);

        return redirect()->route('users.index')
            ->with('success', 'Benutzer wurde erstellt.');
    }

    public function edit(User $user): View
    {
        $roles = Role::orderBy('name')->get();

        return view('users.edit', compact('user', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$user->id,
            'password' => ['nullable', 'confirmed', Rules\Password::defaults()],
            'role' => 'required|exists:roles,name',
            'is_active' => 'boolean',
        ]);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'is_active' => $request->boolean('is_active'),
        ]);

        if (! empty($validated['password'])) {
            $user->update(['password' => Hash::make($validated['password'])]);
        }

        $rolesBefore = $user->roles->pluck('name')->all();

        $user->syncRoles([$validated['role']]);

        if ($rolesBefore !== [$validated['role']]) {
            AuditLog::record('updated', $user, ['roles' => array_map($this->roleLabel(...), $rolesBefore)], ['roles' => [$this->roleLabel($validated['role'])]]);
        }

        return redirect()->route('users.index')
            ->with('success', 'Benutzer wurde aktualisiert.');
    }

    public function destroy(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return redirect()->route('users.index')
                ->with('error', 'Sie können Ihren eigenen Account nicht löschen.');
        }

        $user->delete();

        return redirect()->route('users.index')
            ->with('success', 'Benutzer wurde gelöscht.');
    }

    private function roleLabel(string $name): string
    {
        return Role::where('name', $name)->value('display_name') ?? $name;
    }
}
