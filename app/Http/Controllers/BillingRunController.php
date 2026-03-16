<?php

namespace App\Http\Controllers;

use App\Models\BillingRun;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\BillingService;
use App\Services\SepaXmlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class BillingRunController extends Controller
{
    public function __construct(
        private readonly BillingService $billingService,
    ) {}

    public function index(Request $request): View
    {
        $query = BillingRun::with('creator');

        if ($request->filled('status')) {
            $query->where('status', $request->status);
        }

        $billingRuns = $query->orderBy('created_at', 'desc')->paginate(20)->withQueryString();

        return view('billing-runs.index', compact('billingRuns'));
    }

    public function create(): View
    {
        $defaultDueDays = (int) Setting::get('billing', 'default_due_days', 14);

        return view('billing-runs.create', compact('defaultDueDays'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'description' => 'nullable|string',
            'billing_cycle' => 'required|in:monthly,quarterly,halfyearly,yearly',
            'period_from' => 'required|date',
            'period_to' => 'required|date|after_or_equal:period_from',
            'due_date' => 'required|date|after_or_equal:period_from',
            'include_one_time_fees' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['status'] = 'draft';
        $validated['include_one_time_fees'] = $request->boolean('include_one_time_fees');
        $validated['created_by'] = auth()->id();

        $billingRun = BillingRun::create($validated);

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Abrechnungslauf wurde erstellt.');
    }

    public function show(BillingRun $billingRun): View
    {
        $billingRun->load(['creator', 'confirmer', 'invoices.member', 'sepaExports']);

        $preview = null;
        if (in_array($billingRun->status, ['draft', 'preview'])) {
            $preview = $this->billingService->generatePreview($billingRun);
        }

        // SEPA-Daten-Vollstaendigkeitspruefung
        $missingSepaData = SepaXmlService::getMissingClubSepaData();

        return view('billing-runs.show', compact('billingRun', 'preview', 'missingSepaData'));
    }

    /**
     * Vorschau generieren und Status auf preview setzen.
     */
    public function preview(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== 'draft') {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur Entwuerfe koennen in die Vorschau uebergefuehrt werden.');
        }

        $preview = $this->billingService->generatePreview($billingRun);

        $billingRun->update([
            'status' => 'preview',
            'total_amount' => $preview['totals']['total_amount'],
            'total_members' => $preview['totals']['total_members'],
            'total_sepa_amount' => $preview['totals']['total_sepa_amount'],
            'total_cash_amount' => $preview['totals']['total_cash_amount'],
            'total_transfer_amount' => $preview['totals']['total_transfer_amount'],
        ]);

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Vorschau wurde generiert. Bitte pruefen und bestaetigen.');
    }

    /**
     * Abrechnungslauf bestaetigen.
     */
    public function confirm(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== 'preview') {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur Vorschauen koennen bestaetigt werden.');
        }

        $billingRun->update([
            'status' => 'confirmed',
            'confirmed_by' => auth()->id(),
        ]);

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Abrechnungslauf wurde bestaetigt. Er kann nun ausgefuehrt werden.');
    }

    /**
     * Abrechnungslauf ausfuehren: Rechnungen generieren.
     */
    public function execute(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== 'confirmed') {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur bestaetigte Abrechnungslaeufe koennen ausgefuehrt werden.');
        }

        try {
            $this->billingService->execute($billingRun);

            return redirect()->route('billing-runs.show', $billingRun)
                ->with('success', "Abrechnungslauf wurde ausgefuehrt. {$billingRun->fresh()->total_members} Rechnungen wurden erstellt.");
        } catch (\Exception $e) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Fehler bei der Ausfuehrung: '.$e->getMessage());
        }
    }

    /**
     * Abrechnungslauf stornieren.
     */
    public function cancel(BillingRun $billingRun): RedirectResponse
    {
        if (in_array($billingRun->status, ['executed', 'cancelled'])) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Dieser Abrechnungslauf kann nicht storniert werden.');
        }

        $billingRun->update(['status' => 'cancelled']);

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Abrechnungslauf wurde storniert.');
    }

    /**
     * Rechnungen eines Abrechnungslaufs anzeigen.
     */
    public function invoices(BillingRun $billingRun): View
    {
        $invoices = $billingRun->invoices()
            ->with('member')
            ->orderBy('invoice_number')
            ->paginate(50);

        return view('billing-runs.invoices', compact('billingRun', 'invoices'));
    }

    /**
     * Einzelne Rechnung anzeigen.
     */
    public function showInvoice(BillingRun $billingRun, Invoice $invoice): View
    {
        $invoice->load(['member', 'items.department', 'items.feeStructure', 'billingRun']);

        return view('billing-runs.invoice-detail', compact('billingRun', 'invoice'));
    }
}
