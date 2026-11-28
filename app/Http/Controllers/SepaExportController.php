<?php

namespace App\Http\Controllers;

use AbcAeffchen\Sephpa\SephpaInputException;
use App\Enums\AuditAction;
use App\Enums\BillingRunStatus;
use App\Enums\InvoiceStatus;
use App\Enums\SepaExportStatus;
use App\Enums\SepaTransactionStatus;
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
        if ($billingRun->status !== BillingRunStatus::Executed) {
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
        if ($sepaExport->status === SepaExportStatus::Created) {
            $sepaExport->update([
                'status' => SepaExportStatus::Downloaded,
                'downloaded_at' => now(),
            ]);
        }

        AuditLog::record(AuditAction::Exported, $sepaExport);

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
        $newStatus = SepaExportStatus::tryFrom((string) request('status'));

        // Check and change the status under a lock, so a double click cannot mark the invoices as paid twice
        $changed = DB::transaction(function () use ($sepaExport, $newStatus) {
            $export = SepaExport::whereKey($sepaExport->getKey())->lockForUpdate()->firstOrFail();

            if ($newStatus === null || ! $export->status->canChangeTo($newStatus)) {
                return false;
            }

            $export->update(['status' => $newStatus]);

            // When the export is processed, mark all invoices as paid
            if ($newStatus === SepaExportStatus::Processed) {
                $export->transactions()->update(['status' => SepaTransactionStatus::Success->value]);
                foreach ($export->transactions as $transaction) {
                    $invoice = $transaction->invoice;

                    $invoice?->update([
                        'status' => InvoiceStatus::Paid,
                        'paid_amount' => $invoice->total_amount,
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
