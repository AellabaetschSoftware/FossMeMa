<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $query = AuditLog::with('user')->orderBy('created_at', 'desc');

        if ($request->filled('action')) {
            $query->where('action', $request->action);
        }

        if ($request->filled('auditable_type')) {
            $query->where('auditable_type', $request->auditable_type);
        }

        if ($request->filled('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        if ($request->filled('date_from')) {
            $query->whereDate('created_at', '>=', $request->date_from);
        }

        if ($request->filled('date_to')) {
            $query->whereDate('created_at', '<=', $request->date_to);
        }

        $logs = $query->paginate(50)->withQueryString();

        $users = User::orderBy('name')->get();

        $modelTypes = [
            'App\Models\Club' => 'Vereinsdaten',
            'App\Models\Member' => 'Mitglied',
            'App\Models\Department' => 'Abteilung',
            'App\Models\FeeStructure' => 'Beitragsstruktur',
            'App\Models\PaymentDetail' => 'Zahlungsdaten',
            'App\Models\BillingRun' => 'Abrechnungslauf',
            'App\Models\User' => 'Benutzer',
            'App\Models\OneTimeFee' => 'Einmalige Gebuehr',
            'App\Models\Invoice' => 'Rechnung',
            'App\Models\SepaExport' => 'SEPA-Export',
            'App\Models\AuditLog' => 'Protokoll',
        ];

        return view('audit-logs.index', compact('logs', 'users', 'modelTypes'));
    }
}
