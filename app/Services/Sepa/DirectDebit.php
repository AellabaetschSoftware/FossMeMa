<?php

namespace App\Services\Sepa;

use App\Enums\SepaSequenceType;
use App\Models\Invoice;
use App\Models\PaymentDetail;
use Carbon\CarbonInterface;

/**
 * One planned debit of an export: an invoice with the data that goes to the bank and into the transaction record.
 */
final readonly class DirectDebit
{
    public function __construct(
        public Invoice $invoice,
        public PaymentDetail $paymentDetail,
        public SepaSequenceType $sequenceType,
        public string $mandateReference,
        public CarbonInterface $mandateDate,
        public string $endToEndId,
        public string $remittanceInfo,
    ) {}
}
