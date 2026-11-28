<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreMemberRequest;
use App\Http\Requests\UpdateMemberRequest;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Member;
use App\Services\MemberExportService;
use App\Services\MemberService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MemberController extends Controller
{
    public function __construct(private readonly MemberService $members) {}

    public function index(Request $request): View
    {
        $members = $this->filteredQuery($request)
            ->with(['departments', 'activePaymentDetail'])
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->paginate(20)
            ->withQueryString();

        $departments = Department::where('is_active', true)
            ->orderBy('name')
            ->get();

        return view('members.index', compact('members', 'departments'));
    }

    /**
     * Members matching the search and filter parameters of the member list.
     *
     * @return Builder<Member>
     */
    private function filteredQuery(Request $request): Builder
    {
        $query = Member::query();

        // Search
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%")
                    ->orWhere('member_number', 'like', "%{$search}%")
                    ->orWhere('email', 'like', "%{$search}%");
            });
        }

        // Filter: status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter: department
        if ($departmentUuid = $request->input('department')) {
            $query->whereHas('activeDepartments', function ($q) use ($departmentUuid) {
                $q->where('departments.uuid', $departmentUuid);
            });
        }

        // Filter: billing cycle
        if ($billingCycle = $request->input('billing_cycle')) {
            $query->where('billing_cycle', $billingCycle);
        }

        return $query;
    }

    /**
     * Export the (filtered) member list as XLSX or CSV.
     */
    public function export(Request $request, MemberExportService $exporter): StreamedResponse
    {
        $request->validate(['format' => 'nullable|in:'.implode(',', MemberExportService::FORMATS)]);

        $format = $request->input('format', 'xlsx');
        $query = $this->filteredQuery($request)->orderBy('last_name')->orderBy('first_name');

        AuditLog::recordExport(Member::class, [
            'format' => $format,
            'rows' => (clone $query)->count(),
            'filters' => $request->only(['search', 'status', 'department', 'billing_cycle']),
        ]);

        $fileName = 'Mitglieder_'.now()->format('Y-m-d_His').'.'.$format;
        $contentType = $format === 'csv'
            ? 'text/csv; charset=UTF-8'
            : 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet';

        return response()->streamDownload(
            fn () => $exporter->write($query, $format),
            $fileName,
            ['Content-Type' => $contentType],
        );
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

    public function store(StoreMemberRequest $request): RedirectResponse
    {
        $data = $request->validated();

        if ($warning = $this->duplicateWarning($request, $this->members->duplicates($data))) {
            return $warning;
        }

        $this->members->create($data, $this->actor($request));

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

    public function update(UpdateMemberRequest $request, Member $member): RedirectResponse
    {
        $data = $request->validated();

        // Only when name or birth date were changed: existing pairs must not block every later edit
        if ($this->members->identityChanged($member, $data)
            && ($warning = $this->duplicateWarning($request, $this->members->duplicates($data, $member)))) {
            return $warning;
        }

        $this->members->update($member, $data, $this->actor($request));

        return redirect()->route('members.show', $member)
            ->with('success', 'Mitglied wurde aktualisiert.');
    }

    /**
     * Back to the form with the matching members listed, unless the user already confirmed the duplicate.
     *
     * @param  Collection<int, Member>  $duplicates
     */
    private function duplicateWarning(Request $request, Collection $duplicates): ?RedirectResponse
    {
        if ($duplicates->isEmpty() || $request->boolean('confirm_duplicate')) {
            return null;
        }

        return back()->withInput()->with('duplicates', $duplicates->map(fn (Member $member) => [
            'uuid' => $member->uuid,
            'name' => $member->first_name.' '.$member->last_name,
            'member_number' => $member->member_number,
        ])->all());
    }

    public function destroy(Member $member): RedirectResponse
    {
        $member->delete();

        return redirect()->route('members.index')
            ->with('success', 'Mitglied wurde gelöscht.');
    }
}
