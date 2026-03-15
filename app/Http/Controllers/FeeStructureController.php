<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\FeeStructure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class FeeStructureController extends Controller
{
    public function index(Department $department): View
    {
        $feeStructures = $department->feeStructures()
            ->orderBy('sort_order')
            ->orderBy('name')
            ->paginate(20);

        return view('fee-structures.index', compact('department', 'feeStructures'));
    }

    public function create(Department $department): View
    {
        return view('fee-structures.create', compact('department'));
    }

    public function store(Request $request, Department $department): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'amount_monthly' => 'required|numeric|min:0',
            'amount_quarterly' => 'required|numeric|min:0',
            'amount_halfyearly' => 'required|numeric|min:0',
            'amount_yearly' => 'required|numeric|min:0',
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after:valid_from',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active', true);
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $department->feeStructures()->create($validated);

        return redirect()->route('departments.fee-structures.index', $department)
            ->with('success', 'Beitragsstruktur wurde erstellt.');
    }

    public function edit(Department $department, FeeStructure $feeStructure): View
    {
        return view('fee-structures.edit', compact('department', 'feeStructure'));
    }

    public function update(Request $request, Department $department, FeeStructure $feeStructure): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string|max:500',
            'amount_monthly' => 'required|numeric|min:0',
            'amount_quarterly' => 'required|numeric|min:0',
            'amount_halfyearly' => 'required|numeric|min:0',
            'amount_yearly' => 'required|numeric|min:0',
            'valid_from' => 'required|date',
            'valid_to' => 'nullable|date|after:valid_from',
            'is_active' => 'boolean',
            'sort_order' => 'integer|min:0',
        ]);

        $validated['is_active'] = $request->boolean('is_active');
        $validated['sort_order'] = $validated['sort_order'] ?? 0;

        $feeStructure->update($validated);

        return redirect()->route('departments.fee-structures.index', $department)
            ->with('success', 'Beitragsstruktur wurde aktualisiert.');
    }

    public function destroy(Department $department, FeeStructure $feeStructure): RedirectResponse
    {
        $feeStructure->delete();

        return redirect()->route('departments.fee-structures.index', $department)
            ->with('success', 'Beitragsstruktur wurde geloescht.');
    }
}
