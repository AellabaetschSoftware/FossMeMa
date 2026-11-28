<?php

namespace App\Services\Sepa;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\SepaSequenceType;
use App\Models\BillingRun;
use App\Models\Invoice;

/**
 * Chooses the invoices of a billing run that are collected by direct debit and sorts them into
 * first debits and recurring debits (a mandate that has been used before is "recurring").
 */
class DebitSelector
{
    /**
     * @return array<string, array<int, Invoice>> invoices per sequence type value (first, recurring)
     */
    public function select(BillingRun $billingRun): array
    {
        $invoices = $billingRun->invoices()
            ->where('payment_method', PaymentMethod::SepaDebit)
            ->where('status', InvoiceStatus::Open)
            ->with(['member.activePaymentDetail'])
            ->get();

        $grouped = [SepaSequenceType::First->value => [], SepaSequenceType::Recurring->value => []];

        foreach ($invoices as $invoice) {
            $paymentDetail = $invoice->member->activePaymentDetail;

            // Members whose payment data is not (or no longer) usable for a debit are left out
            if (! $paymentDetail || $paymentDetail->payment_method !== PaymentMethod::SepaDebit) {
                continue;
            }

            if (! $paymentDetail->iban || ! $paymentDetail->mandate_reference) {
                continue;
            }

            $type = $paymentDetail->mandate_first_used_at ? SepaSequenceType::Recurring : SepaSequenceType::First;
            $grouped[$type->value][] = $invoice;
        }

        return $grouped;
    }
}
