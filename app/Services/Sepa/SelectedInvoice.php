<?php

namespace App\Services\Sepa;

use App\Models\Invoice;
use App\Models\Member;
use App\Models\PaymentDetail;

/**
 * An invoice that is collected by direct debit, with the member and the payment data it is collected from.
 */
final readonly class SelectedInvoice
{
    public function __construct(
        public Invoice $invoice,
        public Member $member,
        public PaymentDetail $paymentDetail,
    ) {}
}
