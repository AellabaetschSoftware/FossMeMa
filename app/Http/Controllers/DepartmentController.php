<?php

namespace App\Http\Controllers;

use App\Models\Department;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DepartmentController extends Controller
{
    public function index(): View
    {
        $departments = Department::withCount(['members' => function ($query) {
            $query->whereNull('member_department.left_at');
        }, 'feeStructures'])
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('departments.index', compact('departments'));
    }

    public function create(): View
    {
        return view('departments.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'contact_email' => 'nullable|email|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        Department::create($validated);

        return redirect()->route('departments.index')
            ->with('success', 'Abteilung wurde erstellt.');
    }

    public function edit(Department $department): View
    {
        return view('departments.edit', compact('department'));
    }

    public function update(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'short_name' => 'nullable|string|max:50',
            'description' => 'nullable|string',
            'contact_email' => 'nullable|email|max:255',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $department->update($validated);

        return redirect()->route('departments.index')
            ->with('success', 'Abteilung wurde aktualisiert.');
    }

    public function destroy(Department $department): RedirectResponse
    {
        $activeMemberCount = $department->activeMembers()->count();
        if ($activeMemberCount > 0) {
            return redirect()->route('departments.index')
                ->with('error', "Abteilung kann nicht geloescht werden, da noch {$activeMemberCount} aktive Mitglieder zugeordnet sind.");
        }

        $department->delete();

        return redirect()->route('departments.index')
            ->with('success', 'Abteilung wurde geloescht.');
    }
}
