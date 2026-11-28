<?php

namespace App\Http\Controllers;

use AbcAeffchen\Sephpa\SephpaInputException;
use App\Models\AuditLog;
use App\Models\BillingRun;
use App\Models\SepaExport;
use App\Services\SepaXmlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SepaExportController extends Controller
{
    public function __construct(
        private readonly SepaXmlService $sepaXmlService,
    ) {}

    /**
     * Show all SEPA exports.
     */
    public function index(): View
    {
        $exports = SepaExport::with(['billingRun', 'creator'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('sepa-exports.index', compact('exports'));
    }

    /**
     * Show SEPA export details.
     */
    public function show(SepaExport $sepaExport): View
    {
        $sepaExport->load(['billingRun', 'creator', 'transactions.member', 'transactions.invoice']);

        return view('sepa-exports.show', compact('sepaExport'));
    }

    /**
     * Generate a SEPA export for a billing run.
     */
    public function generate(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== 'executed') {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'SEPA-Export kann nur für ausgeführte Abrechnungsläufe erstellt werden.');
        }

        try {
            $sepaExport = $this->sepaXmlService->generateSepaXml($billingRun);

            return redirect()->route('sepa-exports.show', $sepaExport)
                ->with('success', "SEPA-Export wurde erstellt: {$sepaExport->transaction_count} Transaktionen, Gesamtbetrag: ".number_format((float) $sepaExport->total_amount, 2, ',', '.').' EUR');
        } catch (\RuntimeException $e) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', $e->getMessage());
        } catch (SephpaInputException $e) {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'SEPA-Fehler: '.$e->getMessage());
        }
    }

    /**
     * Download the SEPA XML file.
     */
    public function download(SepaExport $sepaExport): StreamedResponse|RedirectResponse
    {
        if (! Storage::disk('local')->exists($sepaExport->file_path)) {
            return redirect()->route('sepa-exports.show', $sepaExport)
                ->with('error', 'Die SEPA-Datei wurde nicht gefunden.');
        }

        // Update download status
        if ($sepaExport->status === 'created') {
            $sepaExport->update([
                'status' => 'downloaded',
                'downloaded_at' => now(),
            ]);
        }

        AuditLog::record('exported', $sepaExport);

        return Storage::disk('local')->download(
            $sepaExport->file_path,
            $sepaExport->file_name,
            ['Content-Type' => 'application/xml']
        );
    }

    /**
     * Update the SEPA export status.
     */
    public function updateStatus(SepaExport $sepaExport): RedirectResponse
    {
        $newStatus = request('status');

        $allowedTransitions = [
            'created' => ['downloaded', 'submitted'],
            'downloaded' => ['submitted'],
            'submitted' => ['processed', 'rejected'],
        ];

        // Check and change the status under a lock, so a double click cannot mark the invoices as paid twice
        $changed = DB::transaction(function () use ($sepaExport, $newStatus, $allowedTransitions) {
            $export = SepaExport::whereKey($sepaExport->getKey())->lockForUpdate()->firstOrFail();

            if (! isset($allowedTransitions[$export->status]) || ! in_array($newStatus, $allowedTransitions[$export->status], true)) {
                return false;
            }

            $export->update(['status' => $newStatus]);

            // When the export is processed, mark all invoices as paid
            if ($newStatus === 'processed') {
                $export->transactions()->update(['status' => 'success']);
                foreach ($export->transactions as $transaction) {
                    $transaction->invoice->update([
                        'status' => 'paid',
                        'paid_amount' => $transaction->invoice->total_amount,
                        'paid_date' => now()->toDateString(),
                    ]);
                }
            }

            return true;
        });

        if (! $changed) {
            return redirect()->route('sepa-exports.show', $sepaExport)
                ->with('error', 'Ungültiger Statusübergang.');
        }

        return redirect()->route('sepa-exports.show', $sepaExport)
            ->with('success', 'Status wurde aktualisiert.');
    }
}
