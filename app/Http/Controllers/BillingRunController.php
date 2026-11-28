<?php

namespace App\Http\Controllers;

use App\Enums\BillingCycle;
use App\Enums\BillingRunStatus;
use App\Models\BillingRun;
use App\Models\Invoice;
use App\Models\Setting;
use App\Services\BillingService;
use App\Services\SepaXmlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
            'billing_cycle' => ['required', Rule::enum(BillingCycle::class)],
            'period_from' => 'required|date',
            'period_to' => 'required|date|after_or_equal:period_from',
            'due_date' => 'required|date|after_or_equal:period_from',
            'include_one_time_fees' => 'boolean',
            'notes' => 'nullable|string',
        ]);

        $validated['status'] = BillingRunStatus::Draft;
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
        if (in_array($billingRun->status, [BillingRunStatus::Draft, BillingRunStatus::Preview], true)) {
            $preview = $this->billingService->generatePreview($billingRun);
        }

        // SEPA data completeness check
        $missingSepaData = SepaXmlService::getMissingClubSepaData();

        return view('billing-runs.show', compact('billingRun', 'preview', 'missingSepaData'));
    }

    /**
     * Generate the preview and set the status to preview.
     */
    public function preview(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== BillingRunStatus::Draft) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur Entwürfe können in die Vorschau überführt werden.');
        }

        $preview = $this->billingService->generatePreview($billingRun);

        $moved = $billingRun->transitionTo(BillingRunStatus::Preview, [BillingRunStatus::Draft], [
            'total_amount' => $preview['totals']['total_amount'],
            'total_members' => $preview['totals']['total_members'],
            'total_sepa_amount' => $preview['totals']['total_sepa_amount'],
            'total_cash_amount' => $preview['totals']['total_cash_amount'],
            'total_transfer_amount' => $preview['totals']['total_transfer_amount'],
        ]);

        if (! $moved) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur Entwürfe können in die Vorschau überführt werden.');
        }

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Vorschau wurde generiert. Bitte prüfen und bestätigen.');
    }

    /**
     * Confirm the billing run.
     */
    public function confirm(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== BillingRunStatus::Preview) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur Vorschauen können bestätigt werden.');
        }

        if (! $billingRun->transitionTo(BillingRunStatus::Confirmed, [BillingRunStatus::Preview], ['confirmed_by' => auth()->id()])) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur Vorschauen können bestätigt werden.');
        }

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Abrechnungslauf wurde bestätigt. Er kann nun ausgeführt werden.');
    }

    /**
     * Execute the billing run: generate invoices.
     */
    public function execute(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== BillingRunStatus::Confirmed) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Nur bestätigte Abrechnungsläufe können ausgeführt werden.');
        }

        try {
            $this->billingService->execute($billingRun);

            return redirect()->route('billing-runs.show', $billingRun)
                ->with('success', "Abrechnungslauf wurde ausgeführt. {$billingRun->refresh()->total_members} Rechnungen wurden erstellt.");
        } catch (\DomainException $e) {
            // Expected business rule (e.g. the run was executed by another request in the meantime)
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', $e->getMessage());
        } catch (\Exception $e) {
            report($e);

            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Der Abrechnungslauf konnte nicht ausgeführt werden. Es wurden keine Rechnungen erstellt; Details stehen im Anwendungsprotokoll.');
        }
    }

    /**
     * Cancel the billing run.
     */
    public function cancel(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status->isFinished()) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Dieser Abrechnungslauf kann nicht storniert werden.');
        }

        if (! $billingRun->transitionTo(BillingRunStatus::Cancelled, [BillingRunStatus::Draft, BillingRunStatus::Preview, BillingRunStatus::Confirmed])) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'Dieser Abrechnungslauf kann nicht storniert werden.');
        }

        return redirect()->route('billing-runs.show', $billingRun)
            ->with('success', 'Abrechnungslauf wurde storniert.');
    }

    /**
     * Show the invoices of a billing run.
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
     * Show a single invoice.
     */
    public function showInvoice(BillingRun $billingRun, Invoice $invoice): View
    {
        $invoice->load(['member', 'items.department', 'items.feeStructure', 'billingRun']);

        return view('billing-runs.invoice-detail', compact('billingRun', 'invoice'));
    }
}
