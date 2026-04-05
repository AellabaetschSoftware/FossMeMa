<?php

namespace App\Http\Controllers;

use App\Models\Department;
use App\Models\Member;
use App\Rules\ValidIban;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MemberController extends Controller
{
    public function index(Request $request): View
    {
        $query = Member::with(['departments', 'activePaymentDetail']);

        // Suche
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('member_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter: Status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter: Abteilung
        if ($departmentId = $request->input('department_id')) {
            $query->whereHas('activeDepartments', function ($q) use ($departmentId) {
                $q->where('departments.id', $departmentId);
            });
        }

        // Filter: Abrechnungszyklus
        if ($billingCycle = $request->input('billing_cycle')) {
            $query->where('billing_cycle', $billingCycle);
        }

        $members = $query->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('members.index', compact('members', 'departments'));
    }

    public function create(): View
    {
        $departments = Department::where('is_active', true)
            ->with(['activeFeeStructures'])
            ->orderBy('name')
            ->get();

        $nextMemberNumber = Member::generateMemberNumber();

        return view('members.create', compact('departments', 'nextMemberNumber'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_number' => 'required|string|max:50|unique:members',
            'salutation' => 'nullable|string|max:20',
            'title' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:m,f,d',
            'street' => 'nullable|string|max:255',
            'house_number' => 'nullable|string|max:20',
            'zip_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:2',
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'entry_date' => 'required|date',
            'status' => 'required|in:active,passive,exited,deceased',
            'billing_cycle' => 'required|in:monthly,quarterly,halfyearly,yearly',
            'notes' => 'nullable|string',
            // Zahlungsinformationen
            'payment_method' => 'required|in:sepa_debit,bank_transfer,cash',
            'account_holder' => 'nullable|string|max:255',
            'iban' => ['nullable', 'string', 'max:42', new ValidIban],
            'bic' => 'nullable|string|max:11',
            'bank_name' => 'nullable|string|max:255',
            'mandate_reference' => 'nullable|string|max:35',
            'mandate_date' => 'nullable|date',
            // Abteilungen
            'departments' => 'nullable|array',
            'departments.*.department_id' => 'required|exists:departments,id',
            'departments.*.fee_structure_id' => 'required|exists:fee_structures,id',
            'departments.*.joined_at' => 'required|date',
        ]);

        $validated['created_by'] = auth()->id();
        $validated['updated_by'] = auth()->id();

        // IBAN: Leerzeichen entfernen
        if (! empty($validated['iban'])) {
            $validated['iban'] = str_replace(' ', '', $validated['iban']);
        }

        $member = Member::create($validated);

        // Zahlungsinformationen speichern
        $paymentData = [
            'payment_method' => $validated['payment_method'],
            'account_holder' => $validated['account_holder'] ?? null,
            'iban' => $validated['iban'] ?? null,
            'bic' => $validated['bic'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'mandate_reference' => $validated['mandate_reference'] ?? null,
            'mandate_date' => $validated['mandate_date'] ?? null,
            'mandate_status' => $validated['payment_method'] === 'sepa_debit' ? 'active' : null,
            'is_active' => true,
        ];

        $member->paymentDetails()->create($paymentData);

        // Abteilungen zuordnen
        if (! empty($validated['departments'])) {
            foreach ($validated['departments'] as $dept) {
                $member->departments()->attach($dept['department_id'], [
                    'fee_structure_id' => $dept['fee_structure_id'],
                    'joined_at' => $dept['joined_at'],
                ]);
            }
        }

        return redirect()->route('members.index')
            ->with('success', 'Mitglied wurde erstellt.');
    }

    public function show(Member $member): View
    {
        $member->load([
            'departments' => function ($query) {
                $query->withPivot(['fee_structure_id', 'joined_at', 'left_at', 'notes']);
            },
            'paymentDetails',
            'activePaymentDetail',
            'creator',
            'updater',
            'documents.uploader',
        ]);

        return view('members.show', compact('member'));
    }

    public function edit(Member $member): View
    {
        $member->load([
            'departments' => function ($query) {
                $query->withPivot(['fee_structure_id', 'joined_at', 'left_at', 'notes']);
            },
            'activePaymentDetail',
        ]);

        $departments = Department::where('is_active', true)
            ->with(['activeFeeStructures'])
            ->orderBy('name')
            ->get();

        return view('members.edit', compact('member', 'departments'));
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        $validated = $request->validate([
            'salutation' => 'nullable|string|max:20',
            'title' => 'nullable|string|max:50',
            'first_name' => 'required|string|max:255',
            'last_name' => 'required|string|max:255',
            'date_of_birth' => 'nullable|date|before:today',
            'gender' => 'nullable|in:m,f,d',
            'street' => 'nullable|string|max:255',
            'house_number' => 'nullable|string|max:20',
            'zip_code' => 'nullable|string|max:10',
            'city' => 'nullable|string|max:255',
            'country' => 'nullable|string|max:2',
            'phone' => 'nullable|string|max:50',
            'mobile' => 'nullable|string|max:50',
            'email' => 'nullable|email|max:255',
            'entry_date' => 'required|date',
            'exit_date' => 'nullable|date|after_or_equal:entry_date',
            'exit_reason' => 'nullable|string|max:500',
            'status' => 'required|in:active,passive,exited,deceased',
            'billing_cycle' => 'required|in:monthly,quarterly,halfyearly,yearly',
            'notes' => 'nullable|string',
            // Zahlungsinformationen
            'payment_method' => 'required|in:sepa_debit,bank_transfer,cash',
            'account_holder' => 'nullable|string|max:255',
            'iban' => ['nullable', 'string', 'max:42', new ValidIban],
            'bic' => 'nullable|string|max:11',
            'bank_name' => 'nullable|string|max:255',
            'mandate_reference' => 'nullable|string|max:35',
            'mandate_date' => 'nullable|date',
            // Abteilungen
            'departments' => 'nullable|array',
            'departments.*.department_id' => 'required|exists:departments,id',
            'departments.*.fee_structure_id' => 'required|exists:fee_structures,id',
            'departments.*.joined_at' => 'required|date',
        ]);

        $validated['updated_by'] = auth()->id();

        // IBAN: Leerzeichen entfernen
        if (! empty($validated['iban'])) {
            $validated['iban'] = str_replace(' ', '', $validated['iban']);
        }

        $member->update($validated);

        // Zahlungsinformationen aktualisieren
        $activePayment = $member->activePaymentDetail;
        $paymentData = [
            'payment_method' => $validated['payment_method'],
            'account_holder' => $validated['account_holder'] ?? null,
            'iban' => $validated['iban'] ?? null,
            'bic' => $validated['bic'] ?? null,
            'bank_name' => $validated['bank_name'] ?? null,
            'mandate_reference' => $validated['mandate_reference'] ?? null,
            'mandate_date' => $validated['mandate_date'] ?? null,
            'mandate_status' => $validated['payment_method'] === 'sepa_debit' ? 'active' : null,
            'is_active' => true,
        ];

        if ($activePayment) {
            $activePayment->update($paymentData);
        } else {
            $member->paymentDetails()->create($paymentData);
        }

        // Abteilungen synchronisieren
        $existingDeptIds = $member->departments()->pluck('departments.id')->toArray();
        $newDeptIds = [];

        if (! empty($validated['departments'])) {
            foreach ($validated['departments'] as $dept) {
                $newDeptIds[] = (int) $dept['department_id'];
            }

            // Neue Zuordnungen hinzufuegen / bestehende aktualisieren
            foreach ($validated['departments'] as $dept) {
                $deptId = (int) $dept['department_id'];
                if (in_array($deptId, $existingDeptIds)) {
                    $member->departments()->updateExistingPivot($deptId, [
                        'fee_structure_id' => $dept['fee_structure_id'],
                        'joined_at' => $dept['joined_at'],
                    ]);
                } else {
                    $member->departments()->attach($deptId, [
                        'fee_structure_id' => $dept['fee_structure_id'],
                        'joined_at' => $dept['joined_at'],
                    ]);
                }
            }
        }

        // Entfernte Abteilungen als "left" markieren
        $removedDeptIds = array_diff($existingDeptIds, $newDeptIds);
        foreach ($removedDeptIds as $removedId) {
            $member->departments()->updateExistingPivot($removedId, [
                'left_at' => now()->toDateString(),
            ]);
        }

        return redirect()->route('members.show', $member)
            ->with('success', 'Mitglied wurde aktualisiert.');
    }

    public function destroy(Member $member): RedirectResponse
    {
        $member->delete();

        return redirect()->route('members.index')
            ->with('success', 'Mitglied wurde geloescht.');
    }
}
