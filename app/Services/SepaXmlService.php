<?php

namespace App\Services;

use AbcAeffchen\SepaUtilities\SepaUtilities;
use AbcAeffchen\Sephpa\SephpaDirectDebit;
use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\SepaExportStatus;
use App\Enums\SepaSequenceType;
use App\Enums\SepaTransactionStatus;
use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Invoice;
use App\Models\SepaExport;
use App\Models\SepaTransaction;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class SepaXmlService
{
    private const ALREADY_EXPORTED_MESSAGE = 'Für diesen Abrechnungslauf existiert bereits ein SEPA-Export. '
        .'Ein neuer Export ist erst möglich, wenn der bestehende abgelehnt wurde.';

    /**
     * Check whether all required SEPA data is set for the club.
     *
     * @return array<string> List of missing fields
     */
    public static function getMissingClubSepaData(): array
    {
        $club = Club::first();
        $missing = [];

        if (! $club) {
            return ['Vereinsdaten (kein Verein angelegt)'];
        }

        if (empty($club->iban)) {
            $missing[] = 'IBAN';
        }
        if (empty($club->bic)) {
            $missing[] = 'BIC';
        }
        if (empty($club->creditor_id)) {
            $missing[] = 'Gläubiger-ID (Creditor ID)';
        }
        if (empty($club->name) && empty($club->account_holder)) {
            $missing[] = 'Vereinsname oder Kontoinhaber';
        }

        return $missing;
    }

    /**
     * Generate the SEPA XML file for a billing run.
     */
    public function generateSepaXml(BillingRun $billingRun): SepaExport
    {
        // A second export of the same run would debit every member twice.
        // Only a rejected export may be replaced.
        if ($billingRun->sepaExports()->where('status', '!=', SepaExportStatus::Rejected)->exists()) {
            throw new \RuntimeException(self::ALREADY_EXPORTED_MESSAGE);
        }

        $club = Club::first();

        // Check the club's SEPA data
        $missingFields = self::getMissingClubSepaData();
        if (! empty($missingFields)) {
            throw new \RuntimeException(
                'SEPA-Export nicht möglich: Folgende Vereinsdaten fehlen: '.implode(', ', $missingFields)
                .'. Bitte unter Vereinsdaten ergänzen.'
            );
        }

        $messageId = $this->generateMessageId();
        $collectionDate = $billingRun->due_date->format('Y-m-d');

        // Initialize SEPA direct debit (pain.008.001.02)
        try {
            $sepaFile = new SephpaDirectDebit(
                $club->account_holder ?? $club->name,
                $messageId,
                SephpaDirectDebit::SEPA_PAIN_008_001_02
            );
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'SEPA-Initialisierung fehlgeschlagen: '.$e->getMessage()
                .'. Bitte Vereinsdaten (Name/Kontoinhaber) prüfen.'
            );
        }

        $batchBooking = Setting::get('sepa', 'batch_booking', true);

        // Load SEPA-eligible invoices
        $sepaInvoices = $billingRun->invoices()
            ->where('payment_method', PaymentMethod::SepaDebit)
            ->where('status', InvoiceStatus::Open)
            ->with(['member.activePaymentDetail'])
            ->get();

        // Group invoices by sequence type (first vs recurring direct debit)
        $groupedInvoices = [SepaSequenceType::First->value => [], SepaSequenceType::Recurring->value => []];

        foreach ($sepaInvoices as $invoice) {
            $paymentDetail = $invoice->member->activePaymentDetail;

            if (! $paymentDetail || $paymentDetail->payment_method !== PaymentMethod::SepaDebit) {
                continue;
            }

            if (! $paymentDetail->iban || ! $paymentDetail->mandate_reference) {
                continue;
            }

            $seqType = $paymentDetail->mandate_first_used_at ? SepaSequenceType::Recurring : SepaSequenceType::First;
            $groupedInvoices[$seqType->value][] = $invoice;
        }

        $totalAmount = 0;
        $transactionCount = 0;
        $transactions = [];

        // Create a separate collection (PaymentInformation) for each sequence type
        $seqTypeMap = [
            SepaSequenceType::First->value => SepaUtilities::SEQUENCE_TYPE_FIRST,
            SepaSequenceType::Recurring->value => SepaUtilities::SEQUENCE_TYPE_RECURRING,
        ];

        foreach ($seqTypeMap as $seqLabel => $sepaSeqType) {
            if (empty($groupedInvoices[$seqLabel])) {
                continue;
            }

            try {
                $paymentInfo = $sepaFile->addCollection([
                    'pmtInfId' => 'PMT-'.$messageId.'-'.$seqLabel,
                    'lclInstrm' => 'CORE',
                    'seqTp' => $sepaSeqType,
                    'cdtr' => $club->account_holder ?? $club->name,
                    'iban' => $club->iban,
                    'bic' => $club->bic,
                    'ci' => $club->creditor_id,
                    'ccy' => 'EUR',
                    'btchBookg' => $batchBooking ? 'true' : 'false',
                    'reqdColltnDt' => $collectionDate,
                ]);
            } catch (\Throwable $e) {
                throw new \RuntimeException(
                    'SEPA-Lastschrift-Erstellung fehlgeschlagen: '.$e->getMessage()
                    .'. Bitte IBAN, BIC und Gläubiger-ID in den Vereinsdaten prüfen.'
                );
            }

            foreach ($groupedInvoices[$seqLabel] as $invoice) {
                $paymentDetail = $invoice->member->activePaymentDetail;

                $endToEndId = $this->generateEndToEndId($invoice);
                $remittanceInfo = $this->generateRemittanceInfo($invoice, $billingRun);

                try {
                    $paymentInfo->addPayment([
                        'pmtId' => $endToEndId,
                        'instdAmt' => number_format((float) $invoice->total_amount, 2, '.', ''),
                        'mndtId' => $paymentDetail->mandate_reference,
                        'dtOfSgntr' => $paymentDetail->mandate_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                        'dbtr' => $paymentDetail->account_holder ?? $invoice->member->full_name,
                        'iban' => $paymentDetail->iban,
                        'bic' => $paymentDetail->bic,
                        'rmtInf' => $remittanceInfo,
                    ]);
                } catch (\Throwable $e) {
                    throw new \RuntimeException(
                        'SEPA-Zahlung für Mitglied '.$invoice->member->full_name.' fehlgeschlagen: '
                        .$e->getMessage().'. Bitte Zahlungsdaten des Mitglieds prüfen.'
                    );
                }

                $transactions[] = [
                    'invoice' => $invoice,
                    'amount' => $invoice->total_amount,
                    'mandate_reference' => $paymentDetail->mandate_reference,
                    'mandate_date' => $paymentDetail->mandate_date ?? now(),
                    'sequence_type' => $seqLabel,
                    'end_to_end_id' => $endToEndId,
                    'remittance_info' => $remittanceInfo,
                ];

                $totalAmount += (float) $invoice->total_amount;
                $transactionCount++;
            }

        }

        if ($transactionCount === 0) {
            throw new \RuntimeException('Keine SEPA-fähigen Rechnungen für den Export gefunden.');
        }

        // Generate and store the XML
        try {
            $xmlContent = $sepaFile->generateOutput()[0]['data'];
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'SEPA-XML-Generierung fehlgeschlagen: '.$e->getMessage()
            );
        }
        $fileName = 'SEPA_'.now()->format('Y-m-d').'_'.str_pad((string) $billingRun->id, 3, '0', STR_PAD_LEFT).'_'.$messageId.'.xml';
        $filePath = 'sepa/'.$fileName;

        Storage::disk('local')->put($filePath, $xmlContent);

        $fileHash = hash('sha256', $xmlContent);

        // Persist the SepaExport in the DB (incl. first use of the mandate)
        try {
            return $this->persistExport($billingRun, $messageId, $fileName, $filePath, $fileHash, $collectionDate, $totalAmount, $transactionCount, $transactions);
        } catch (\Throwable $e) {
            // No export record, so no orphaned file either
            Storage::disk('local')->delete($filePath);

            throw $e;
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $transactions
     */
    private function persistExport(BillingRun $billingRun, string $messageId, string $fileName, string $filePath, string $fileHash, string $collectionDate, float|int|string $totalAmount, int $transactionCount, array $transactions): SepaExport
    {
        return DB::transaction(function () use ($billingRun, $messageId, $fileName, $filePath, $fileHash, $collectionDate, $totalAmount, $transactionCount, $transactions) {
            // Check again under a lock: a concurrent request may have exported this run in the meantime
            BillingRun::whereKey($billingRun->getKey())->lockForUpdate()->first();

            if ($billingRun->sepaExports()->where('status', '!=', SepaExportStatus::Rejected)->exists()) {
                throw new \RuntimeException(self::ALREADY_EXPORTED_MESSAGE);
            }

            $sepaExport = SepaExport::create([
                'billing_run_id' => $billingRun->id,
                'message_id' => $messageId,
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_hash' => $fileHash,
                'collection_date' => $collectionDate,
                'total_amount' => $totalAmount,
                'transaction_count' => $transactionCount,
                'status' => SepaExportStatus::Created,
                'created_by' => auth()->id(),
            ]);

            // Store individual transactions
            foreach ($transactions as $txData) {
                SepaTransaction::create([
                    'sepa_export_id' => $sepaExport->id,
                    'invoice_id' => $txData['invoice']->id,
                    'member_id' => $txData['invoice']->member_id,
                    'amount' => $txData['amount'],
                    'mandate_reference' => $txData['mandate_reference'],
                    'mandate_date' => $txData['mandate_date'],
                    'sequence_type' => $txData['sequence_type'],
                    'end_to_end_id' => $txData['end_to_end_id'],
                    'remittance_info' => $txData['remittance_info'],
                    'status' => SepaTransactionStatus::Pending,
                ]);
            }

            // Mark the first use of the mandate within the transaction
            foreach ($transactions as $txData) {
                $paymentDetail = $txData['invoice']->member->activePaymentDetail;
                if ($paymentDetail && ! $paymentDetail->mandate_first_used_at) {
                    $paymentDetail->update(['mandate_first_used_at' => now()]);
                }
            }

            return $sepaExport;
        });
    }

    /**
     * Generate a unique message ID.
     */
    private function generateMessageId(): string
    {
        return 'MSG-'.now()->format('Ymd-His').'-'.Str::random(6);
    }

    /**
     * Generate an end-to-end ID for a transaction.
     */
    private function generateEndToEndId(Invoice $invoice): string
    {
        return 'E2E-'.$invoice->invoice_number;
    }

    /**
     * Generate the remittance information.
     */
    private function generateRemittanceInfo(Invoice $invoice, BillingRun $billingRun): string
    {
        $club = Club::first();
        $info = ($club->short_name ?? $club->name ?? 'Verein')
            .' '.$billingRun->name
            .' '.$invoice->invoice_number;

        // SEPA allows at most 140 characters
        return Str::limit($info, 140, '');
    }
}
