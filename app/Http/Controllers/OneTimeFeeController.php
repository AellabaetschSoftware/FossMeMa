<?php

namespace App\Http\Controllers;

use App\Enums\MemberStatus;
use App\Enums\OneTimeFeeStatus;
use App\Models\Member;
use App\Models\OneTimeFee;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OneTimeFeeController extends Controller
{
    public function index(Request $request): View
    {
        $query = OneTimeFee::with(['member', 'creator']);

        if ($request->filled('member')) {
            $query->whereHas('member', fn ($q) => $q->where('members.uuid', $request->member));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('description', 'like', "%{$search}%")
                    ->orWhereHas('member', function ($mq) use ($search) {
                        $mq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('member_number', 'like', "%{$search}%");
                    });
            });
        }

        $fees = $query->orderBy('fee_date', 'desc')->paginate(20)->withQueryString();
        $members = Member::where('status', MemberStatus::Active)->orderBy('last_name')->get();

        return view('one-time-fees.index', compact('fees', 'members'));
    }

    public function create(Request $request): View
    {
        $members = Member::where('status', MemberStatus::Active)->orderBy('last_name')->get();
        $selectedMemberId = $request->member_id;

        return view('one-time-fees.create', compact('members', 'selectedMemberId'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'fee_date' => 'required|date',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $validated['status'] = OneTimeFeeStatus::Pending;
        $validated['created_by'] = auth()->id();

        OneTimeFee::create($validated);

        return redirect()->route('one-time-fees.index')
            ->with('success', 'Einmalige Gebühr wurde erstellt.');
    }

    public function edit(OneTimeFee $oneTimeFee): View
    {
        $members = Member::where('status', MemberStatus::Active)->orderBy('last_name')->get();

        return view('one-time-fees.edit', compact('oneTimeFee', 'members'));
    }

    public function update(Request $request, OneTimeFee $oneTimeFee): RedirectResponse
    {
        if ($oneTimeFee->status !== OneTimeFeeStatus::Pending) {
            return redirect()->route('one-time-fees.index')
                ->with('error', 'Nur offene Gebühren können bearbeitet werden.');
        }

        $validated = $request->validate([
            'member_id' => 'required|exists:members,id',
            'description' => 'required|string|max:255',
            'amount' => 'required|numeric|min:0.01',
            'fee_date' => 'required|date',
            'due_date' => 'nullable|date',
            'notes' => 'nullable|string|max:500',
        ]);

        $oneTimeFee->update($validated);

        return redirect()->route('one-time-fees.index')
            ->with('success', 'Einmalige Gebühr wurde aktualisiert.');
    }

    public function destroy(OneTimeFee $oneTimeFee): RedirectResponse
    {
        if ($oneTimeFee->status !== OneTimeFeeStatus::Pending) {
            return redirect()->route('one-time-fees.index')
                ->with('error', 'Nur offene Gebühren können gelöscht werden.');
        }

        $oneTimeFee->delete();

        return redirect()->route('one-time-fees.index')
            ->with('success', 'Einmalige Gebühr wurde gelöscht.');
    }
}
