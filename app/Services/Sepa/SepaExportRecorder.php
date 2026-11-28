<?php

namespace App\Services\Sepa;

use App\Enums\SepaExportStatus;
use App\Enums\SepaTransactionStatus;
use App\Models\BillingRun;
use App\Models\SepaExport;
use App\Models\SepaTransaction;
use Illuminate\Support\Facades\DB;

/**
 * Saves an export in the database: the export, its transactions and the first use of each mandate,
 * all in one transaction.
 */
class SepaExportRecorder
{
    private const ALREADY_EXPORTED_MESSAGE = 'Für diesen Abrechnungslauf existiert bereits ein SEPA-Export. '
        .'Ein neuer Export ist erst möglich, wenn der bestehende abgelehnt wurde.';

    /**
     * A second export of the same run would debit every member twice. Only a rejected export may be replaced.
     *
     * @throws \RuntimeException
     */
    public function ensureNotExported(BillingRun $billingRun): void
    {
        if ($billingRun->sepaExports()->where('status', '!=', SepaExportStatus::Rejected)->exists()) {
            throw new \RuntimeException(self::ALREADY_EXPORTED_MESSAGE);
        }
    }

    public function record(BillingRun $billingRun, string $messageId, string $fileName, string $filePath, string $fileHash, string $collectionDate, SepaDocument $document): SepaExport
    {
        return DB::transaction(function () use ($billingRun, $messageId, $fileName, $filePath, $fileHash, $collectionDate, $document) {
            // Check again under a lock: a concurrent request may have exported this run in the meantime
            BillingRun::whereKey($billingRun->getKey())->lockForUpdate()->first();
            $this->ensureNotExported($billingRun);

            $export = SepaExport::create([
                'billing_run_id' => $billingRun->id,
                'message_id' => $messageId,
                'file_name' => $fileName,
                'file_path' => $filePath,
                'file_hash' => $fileHash,
                'collection_date' => $collectionDate,
                'total_amount' => $document->totalAmount,
                'transaction_count' => $document->transactionCount(),
                'status' => SepaExportStatus::Created,
                'created_by' => auth()->id(),
            ]);

            foreach ($document->debits as $debit) {
                SepaTransaction::create([
                    'sepa_export_id' => $export->id,
                    'invoice_id' => $debit->invoice->id,
                    'member_id' => $debit->invoice->member_id,
                    'amount' => $debit->invoice->total_amount,
                    'mandate_reference' => $debit->mandateReference,
                    'mandate_date' => $debit->mandateDate,
                    'sequence_type' => $debit->sequenceType,
                    'end_to_end_id' => $debit->endToEndId,
                    'remittance_info' => $debit->remittanceInfo,
                    'status' => SepaTransactionStatus::Pending,
                ]);
            }

            // The mandate has been used now: the next export collects it as a recurring debit
            foreach ($document->debits as $debit) {
                $paymentDetail = $debit->invoice->member->activePaymentDetail;

                if ($paymentDetail && ! $paymentDetail->mandate_first_used_at) {
                    $paymentDetail->update(['mandate_first_used_at' => now()]);
                }
            }

            return $export;
        });
    }
}
