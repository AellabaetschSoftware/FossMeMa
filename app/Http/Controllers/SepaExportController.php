<?php

namespace App\Http\Controllers;

use AbcAeffchen\Sephpa\SephpaInputException;
use App\Models\BillingRun;
use App\Models\SepaExport;
use App\Services\SepaXmlService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SepaExportController extends Controller
{
    public function __construct(
        private readonly SepaXmlService $sepaXmlService,
    ) {}

    /**
     * Alle SEPA-Exporte anzeigen.
     */
    public function index(): View
    {
        $exports = SepaExport::with(['billingRun', 'creator'])
            ->orderBy('created_at', 'desc')
            ->paginate(20);

        return view('sepa-exports.index', compact('exports'));
    }

    /**
     * SEPA-Export Details anzeigen.
     */
    public function show(SepaExport $sepaExport): View
    {
        $sepaExport->load(['billingRun', 'creator', 'transactions.member', 'transactions.invoice']);

        return view('sepa-exports.show', compact('sepaExport'));
    }

    /**
     * SEPA-Export fuer einen Abrechnungslauf generieren.
     */
    public function generate(BillingRun $billingRun): RedirectResponse
    {
        if ($billingRun->status !== 'executed') {
            return redirect()->route('billing-runs.show', $billingRun)
                ->with('error', 'SEPA-Export kann nur fuer ausgefuehrte Abrechnungslaeufe erstellt werden.');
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
     * SEPA-XML-Datei herunterladen.
     */
    public function download(SepaExport $sepaExport): StreamedResponse|RedirectResponse
    {
        if (! Storage::disk('local')->exists($sepaExport->file_path)) {
            return redirect()->route('sepa-exports.show', $sepaExport)
                ->with('error', 'Die SEPA-Datei wurde nicht gefunden.');
        }

        // Download-Status aktualisieren
        if ($sepaExport->status === 'created') {
            $sepaExport->update([
                'status' => 'downloaded',
                'downloaded_at' => now(),
            ]);
        }

        return Storage::disk('local')->download(
            $sepaExport->file_path,
            $sepaExport->file_name,
            ['Content-Type' => 'application/xml']
        );
    }

    /**
     * SEPA-Export Status aktualisieren.
     */
    public function updateStatus(SepaExport $sepaExport): RedirectResponse
    {
        $newStatus = request('status');

        $allowedTransitions = [
            'created' => ['downloaded', 'submitted'],
            'downloaded' => ['submitted'],
            'submitted' => ['processed', 'rejected'],
        ];

        $currentStatus = $sepaExport->status;
        if (! isset($allowedTransitions[$currentStatus]) || ! in_array($newStatus, $allowedTransitions[$currentStatus])) {
            return redirect()->route('sepa-exports.show', $sepaExport)
                ->with('error', 'Ungueltiger Statusuebergang.');
        }

        $sepaExport->update(['status' => $newStatus]);

        // Bei verarbeitetem Export alle Rechnungen als bezahlt markieren
        if ($newStatus === 'processed') {
            $sepaExport->transactions()->update(['status' => 'success']);
            foreach ($sepaExport->transactions as $transaction) {
                $transaction->invoice->update([
                    'status' => 'paid',
                    'paid_amount' => $transaction->invoice->total_amount,
                    'paid_date' => now()->toDateString(),
                ]);
            }
        }

        return redirect()->route('sepa-exports.show', $sepaExport)
            ->with('success', 'Status wurde aktualisiert.');
    }
}
