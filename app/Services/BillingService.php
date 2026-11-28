<?php

namespace App\Services;

use App\Enums\BillingRunStatus;
use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\MemberStatus;
use App\Enums\OneTimeFeeStatus;
use App\Enums\PaymentMethod;
use App\Models\BillingRun;
use App\Models\FeeStructure;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\OneTimeFee;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class BillingService
{
    /**
     * Generate a preview for a billing run.
     * Calculates the fees for all affected members.
     *
     * @return array{members: array<int, array{member: Member, items: array<int, array<string, mixed>>, total_amount: float|int, payment_method: PaymentMethod}>, totals: array<string, float|int>}
     */
    public function generatePreview(BillingRun $billingRun): array
    {
        $members = $this->getEligibleMembers($billingRun);
        $preview = [];
        $totals = [
            'total_amount' => 0,
            'total_members' => 0,
            'total_sepa_amount' => 0,
            'total_cash_amount' => 0,
            'total_transfer_amount' => 0,
        ];

        foreach ($members as $member) {
            $items = $this->calculateMemberFees($member, $billingRun);

            if ($billingRun->include_one_time_fees) {
                $oneTimeFeeItems = $this->getPendingOneTimeFees($member);
                $items = array_merge($items, $oneTimeFeeItems);
            }

            if (empty($items)) {
                continue;
            }

            $totalAmount = array_sum(array_column($items, 'amount'));
            $paymentMethod = $member->activePaymentDetail->payment_method ?? PaymentMethod::BankTransfer;

            $preview[] = [
                'member' => $member,
                'items' => $items,
                'total_amount' => $totalAmount,
                'payment_method' => $paymentMethod,
            ];

            $totals['total_amount'] += $totalAmount;
            $totals['total_members']++;

            match ($paymentMethod) {
                PaymentMethod::SepaDebit => $totals['total_sepa_amount'] += $totalAmount,
                PaymentMethod::Cash => $totals['total_cash_amount'] += $totalAmount,
                default => $totals['total_transfer_amount'] += $totalAmount,
            };
        }

        return [
            'members' => $preview,
            'totals' => $totals,
        ];
    }

    /**
     * Execute the billing run: create invoices and line items.
     */
    public function execute(BillingRun $billingRun): void
    {
        DB::transaction(function () use ($billingRun) {
            // Read the run again under a lock: the status checked by the caller may be outdated
            // when a second request (e.g. a double click) executes the same run at the same time
            $run = BillingRun::whereKey($billingRun->getKey())->lockForUpdate()->firstOrFail();

            if ($run->status !== BillingRunStatus::Confirmed) {
                throw new \DomainException('Nur bestätigte Abrechnungsläufe können ausgeführt werden.');
            }

            $preview = $this->generatePreview($run);

            foreach ($preview['members'] as $memberData) {
                $invoice = Invoice::create([
                    'billing_run_id' => $run->id,
                    'member_id' => $memberData['member']->id,
                    'invoice_number' => Invoice::generateInvoiceNumber(),
                    'total_amount' => $memberData['total_amount'],
                    'status' => InvoiceStatus::Open,
                    'payment_method' => $memberData['payment_method'],
                    'due_date' => $run->due_date,
                ]);

                foreach ($memberData['items'] as $item) {
                    InvoiceItem::create([
                        'invoice_id' => $invoice->id,
                        'type' => $item['type'],
                        'description' => $item['description'],
                        'amount' => $item['amount'],
                        'department_id' => $item['department_id'] ?? null,
                        'fee_structure_id' => $item['fee_structure_id'] ?? null,
                        'one_time_fee_id' => $item['one_time_fee_id'] ?? null,
                        'period_from' => $item['period_from'] ?? null,
                        'period_to' => $item['period_to'] ?? null,
                    ]);

                    // Mark the one-time fee as billed
                    if (isset($item['one_time_fee_id'])) {
                        OneTimeFee::where('id', $item['one_time_fee_id'])
                            ->update([
                                'status' => OneTimeFeeStatus::Invoiced,
                                'invoice_id' => $invoice->id,
                            ]);
                    }
                }
            }

            // Update totals
            $run->update([
                'status' => BillingRunStatus::Executed,
                'execution_date' => now()->toDateString(),
                'total_amount' => $preview['totals']['total_amount'],
                'total_members' => $preview['totals']['total_members'],
                'total_sepa_amount' => $preview['totals']['total_sepa_amount'],
                'total_cash_amount' => $preview['totals']['total_cash_amount'],
                'total_transfer_amount' => $preview['totals']['total_transfer_amount'],
            ]);
        });

        $billingRun->refresh();
    }

    /**
     * Determine the eligible members for the billing run.
     *
     * @return Collection<int, Member>
     */
    private function getEligibleMembers(BillingRun $billingRun): Collection
    {
        return Member::where('status', MemberStatus::Active)
            ->where('billing_cycle', $billingRun->billing_cycle)
            ->where('entry_date', '<=', $billingRun->period_to)
            ->with(['activeDepartments', 'activePaymentDetail'])
            ->get();
    }

    /**
     * Calculate the fees of a member.
     *
     * @return array<int, array{type: InvoiceItemType, description: string, amount: float, department_id: int, fee_structure_id: int, period_from: string, period_to: string}>
     */
    private function calculateMemberFees(Member $member, BillingRun $billingRun): array
    {
        $items = [];

        foreach ($member->activeDepartments as $department) {
            $feeStructureId = $department->pivot->fee_structure_id;
            $feeStructure = FeeStructure::find($feeStructureId);

            if (! $feeStructure || ! $feeStructure->is_active) {
                continue;
            }

            $amount = (float) $feeStructure->amountForCycle($billingRun->billing_cycle);

            if ($amount <= 0) {
                continue;
            }

            $items[] = [
                'type' => InvoiceItemType::MembershipFee,
                'description' => "Abt. {$department->name} - {$feeStructure->name} ({$billingRun->period_from->format('m/Y')}-{$billingRun->period_to->format('m/Y')})",
                'amount' => $amount,
                'department_id' => $department->id,
                'fee_structure_id' => $feeStructure->id,
                'period_from' => $billingRun->period_from->format('Y-m-d'),
                'period_to' => $billingRun->period_to->format('Y-m-d'),
            ];
        }

        return $items;
    }

    /**
     * Load the open one-time fees of a member.
     *
     * @return array<int, array{type: InvoiceItemType, description: string, amount: float, one_time_fee_id: int}>
     */
    private function getPendingOneTimeFees(Member $member): array
    {
        $fees = OneTimeFee::where('member_id', $member->id)
            ->where('status', OneTimeFeeStatus::Pending)
            ->get();

        $items = [];
        foreach ($fees as $fee) {
            $items[] = [
                'type' => InvoiceItemType::OneTimeFee,
                'description' => $fee->description,
                'amount' => (float) $fee->amount,
                'one_time_fee_id' => $fee->id,
            ];
        }

        return $items;
    }
}
