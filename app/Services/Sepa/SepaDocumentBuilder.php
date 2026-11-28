<?php

namespace App\Services\Sepa;

use AbcAeffchen\SepaUtilities\SepaUtilities;
use AbcAeffchen\Sephpa\PaymentCollections\SepaPaymentCollection;
use AbcAeffchen\Sephpa\SephpaDirectDebit;
use App\Enums\SepaSequenceType;
use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Invoice;
use App\Models\Setting;
use Illuminate\Support\Str;

/**
 * Builds the SEPA direct debit file (pain.008.001.02) for the selected invoices.
 *
 * The Sephpa library validates and sanitizes the data; its errors are turned into messages that tell
 * the treasurer which data to check.
 */
class SepaDocumentBuilder
{
    /**
     * @param  array<string, array<int, SelectedInvoice>>  $invoicesBySequenceType  see DebitSelector::select()
     *
     * @throws \RuntimeException when the library refuses the data or there is nothing to collect
     */
    public function build(Club $club, BillingRun $billingRun, string $messageId, string $collectionDate, array $invoicesBySequenceType): SepaDocument
    {
        $creditorName = $club->account_holder ?? $club->name;
        $file = $this->createFile($creditorName, $messageId);
        $batchBooking = Setting::get('sepa', 'batch_booking', true);

        $debits = [];
        $totalAmount = 0;

        // One collection (PaymentInformation) per sequence type
        foreach ($this->libraryConstants() as $typeValue => $libraryConstant) {
            if (empty($invoicesBySequenceType[$typeValue])) {
                continue;
            }

            $collection = $this->addCollection($file, [
                'pmtInfId' => 'PMT-'.$messageId.'-'.$typeValue,
                'lclInstrm' => 'CORE',
                'seqTp' => $libraryConstant,
                'cdtr' => $creditorName,
                'iban' => $club->iban,
                'bic' => $club->bic,
                'ci' => $club->creditor_id,
                'ccy' => 'EUR',
                'btchBookg' => $batchBooking ? 'true' : 'false',
                'reqdColltnDt' => $collectionDate,
            ]);

            foreach ($invoicesBySequenceType[$typeValue] as $selected) {
                $debit = $this->debitFor($selected, SepaSequenceType::from($typeValue), $club, $billingRun);

                $this->addPayment($collection, $selected, $debit);

                $debits[] = $debit;
                $totalAmount += (float) $selected->invoice->total_amount;
            }
        }

        if ($debits === []) {
            throw new \RuntimeException('Keine SEPA-fähigen Rechnungen für den Export gefunden.');
        }

        return new SepaDocument($this->render($file), $debits, $totalAmount);
    }

    /**
     * The sequence types we export and the library constant of each (first debit before recurring ones).
     *
     * @return array<string, string>
     */
    private function libraryConstants(): array
    {
        return [
            SepaSequenceType::First->value => SepaUtilities::SEQUENCE_TYPE_FIRST,
            SepaSequenceType::Recurring->value => SepaUtilities::SEQUENCE_TYPE_RECURRING,
        ];
    }

    private function createFile(string $creditorName, string $messageId): SephpaDirectDebit
    {
        try {
            return new SephpaDirectDebit($creditorName, $messageId, SephpaDirectDebit::SEPA_PAIN_008_001_02);
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'SEPA-Initialisierung fehlgeschlagen: '.$e->getMessage()
                .'. Bitte Vereinsdaten (Name/Kontoinhaber) prüfen.'
            );
        }
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function addCollection(SephpaDirectDebit $file, array $data): SepaPaymentCollection
    {
        try {
            return $file->addCollection($data);
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'SEPA-Lastschrift-Erstellung fehlgeschlagen: '.$e->getMessage()
                .'. Bitte IBAN, BIC und Gläubiger-ID in den Vereinsdaten prüfen.'
            );
        }
    }

    private function addPayment(SepaPaymentCollection $collection, SelectedInvoice $selected, DirectDebit $debit): void
    {
        $invoice = $selected->invoice;
        $paymentDetail = $selected->paymentDetail;

        try {
            $collection->addPayment([
                'pmtId' => $debit->endToEndId,
                'instdAmt' => number_format((float) $invoice->total_amount, 2, '.', ''),
                'mndtId' => $debit->mandateReference,
                'dtOfSgntr' => $paymentDetail->mandate_date?->format('Y-m-d') ?? now()->format('Y-m-d'),
                'dbtr' => $paymentDetail->account_holder ?? $selected->member->full_name,
                'iban' => $paymentDetail->iban,
                'bic' => $paymentDetail->bic,
                'rmtInf' => $debit->remittanceInfo,
            ]);
        } catch (\Throwable $e) {
            throw new \RuntimeException(
                'SEPA-Zahlung für Mitglied '.$selected->member->full_name.' fehlgeschlagen: '
                .$e->getMessage().'. Bitte Zahlungsdaten des Mitglieds prüfen.'
            );
        }
    }

    private function debitFor(SelectedInvoice $selected, SepaSequenceType $type, Club $club, BillingRun $billingRun): DirectDebit
    {
        $invoice = $selected->invoice;
        $paymentDetail = $selected->paymentDetail;

        return new DirectDebit(
            invoice: $invoice,
            paymentDetail: $paymentDetail,
            sequenceType: $type,
            mandateReference: (string) $paymentDetail->mandate_reference,
            mandateDate: $paymentDetail->mandate_date ?? now(),
            endToEndId: 'E2E-'.$invoice->invoice_number,
            remittanceInfo: $this->remittanceInfo($invoice, $club, $billingRun),
        );
    }

    /**
     * Purpose of payment: club, billing run and invoice number. SEPA allows at most 140 characters.
     */
    private function remittanceInfo(Invoice $invoice, Club $club, BillingRun $billingRun): string
    {
        $info = ($club->short_name ?? $club->name ?? 'Verein')
            .' '.$billingRun->name
            .' '.$invoice->invoice_number;

        return Str::limit($info, 140, '');
    }

    private function render(SephpaDirectDebit $file): string
    {
        try {
            return $file->generateOutput()[0]['data'];
        } catch (\Throwable $e) {
            throw new \RuntimeException('SEPA-XML-Generierung fehlgeschlagen: '.$e->getMessage());
        }
    }
}
