<?php

namespace App\Services\Sepa;

use App\Enums\InvoiceStatus;
use App\Enums\PaymentMethod;
use App\Enums\SepaSequenceType;
use App\Models\BillingRun;

/**
 * Chooses the invoices of a billing run that are collected by direct debit and sorts them into
 * first debits and recurring debits (a mandate that has been used before is "recurring").
 */
class DebitSelector
{
    /**
     * @return array<string, array<int, SelectedInvoice>> invoices per sequence type value (first, recurring)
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
            // The relation includes deleted members and falls back to a placeholder, so this is a type guard only
            $member = $invoice->member;
            $paymentDetail = $member?->activePaymentDetail;

            // Members whose payment data is not (or no longer) usable for a debit are left out
            if (! $member || ! $paymentDetail || $paymentDetail->payment_method !== PaymentMethod::SepaDebit) {
                continue;
            }

            if (! $paymentDetail->iban || ! $paymentDetail->mandate_reference) {
                continue;
            }

            $type = $paymentDetail->mandate_first_used_at ? SepaSequenceType::Recurring : SepaSequenceType::First;
            $grouped[$type->value][] = new SelectedInvoice($invoice, $member, $paymentDetail);
        }

        return $grouped;
    }
}
