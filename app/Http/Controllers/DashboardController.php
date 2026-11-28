<?php

namespace App\Http\Controllers;

use App\Enums\BillingRunStatus;
use App\Enums\MemberStatus;
use App\Models\AuditLog;
use App\Models\BillingRun;
use App\Models\Department;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\SepaExport;
use Illuminate\Support\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        $currentYear = Carbon::now()->year;

        // Member statistics
        $totalMembers = Member::where('status', MemberStatus::Active)->count();
        $newMembersThisYear = Member::where('status', MemberStatus::Active)
            ->whereYear('entry_date', $currentYear)
            ->count();
        $exitedThisYear = Member::where('status', MemberStatus::Exited)
            ->whereYear('exit_date', $currentYear)
            ->count();
        $totalDepartments = Department::count();

        // Member growth (last 12 months)
        $memberGrowth = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = Carbon::now()->subMonths($i);
            $monthLabel = $date->translatedFormat('M Y');

            $endOfMonth = $date->copy()->endOfMonth();

            $count = Member::where('entry_date', '<=', $endOfMonth)
                ->where(function ($q) use ($endOfMonth) {
                    $q->whereNull('exit_date')
                        ->orWhere('exit_date', '>', $endOfMonth);
                })
                ->count();

            $memberGrowth[] = [
                'label' => $monthLabel,
                'count' => $count,
            ];
        }

        // Department distribution
        $departmentDistribution = Department::withCount(['members' => function ($q) {
            $q->where('members.status', 'active')
                ->whereNull('member_department.left_at');
        }])->orderBy('name')->get()->map(fn ($d) => [
            'name' => $d->name,
            'count' => $d->members_count,
        ])->toArray();

        // Financial overview
        $billingRunsThisYear = BillingRun::whereYear('created_at', $currentYear)
            ->where('status', BillingRunStatus::Executed)
            ->count();
        $totalBilled = Invoice::whereHas('billingRun', function ($q) use ($currentYear) {
            $q->whereYear('created_at', $currentYear)->where('status', BillingRunStatus::Executed);
        })->sum('total_amount');
        $totalSepa = SepaExport::whereYear('created_at', $currentYear)
            ->sum('total_amount');

        // Recent activity
        $recentActivity = AuditLog::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(10)
            ->get();

        return view('dashboard', compact(
            'totalMembers',
            'newMembersThisYear',
            'exitedThisYear',
            'totalDepartments',
            'memberGrowth',
            'departmentDistribution',
            'billingRunsThisYear',
            'totalBilled',
            'totalSepa',
            'recentActivity'
        ));
    }
}
