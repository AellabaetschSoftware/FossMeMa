<?php

namespace App\Services\Correspondence;

use App\Enums\BillingCycle;
use App\Enums\OneTimeFeeStatus;
use App\Models\Department;
use App\Models\FeeStructure;
use App\Models\Member;

/**
 * Fee figures of one member as shown in letters: regular fees of the active departments and open
 * one-time fees. Fee structures are loaded once per instance, not once per placeholder.
 */
class MemberFeeSummary
{
    /** @var array<int, FeeStructure|null> */
    private array $feeStructures = [];

    /**
     * Regular fee of all active departments for a billing cycle.
     */
    public function recurring(Member $member, BillingCycle $cycle): float
    {
        $total = 0.0;

        foreach ($this->activeFeeStructures($member) as [, $feeStructure]) {
            $total += (float) $feeStructure->amountForCycle($cycle);
        }

        return $total;
    }

    /**
     * Regular fee for the member's own billing cycle.
     */
    public function recurringForOwnCycle(Member $member): float
    {
        return $this->recurring($member, $this->cycleOf($member));
    }

    /**
     * Fee per department, e.g. "Fußball: 120,00 EUR, Tennis: 60,00 EUR".
     */
    public function breakdown(Member $member): string
    {
        $cycle = $this->cycleOf($member);
        $details = [];

        foreach ($this->activeFeeStructures($member) as [$department, $feeStructure]) {
            $details[] = $department->name.': '.self::money((float) $feeStructure->amountForCycle($cycle));
        }

        return implode(', ', $details) ?: 'Keine Beiträge';
    }

    /**
     * Sum of the open one-time fees (pending or invoiced).
     */
    public function openOneTime(Member $member): float
    {
        return (float) $member->oneTimeFees->whereIn('status', OneTimeFeeStatus::open())->sum('amount');
    }

    public function oneTimeBreakdown(Member $member): string
    {
        $fees = $member->oneTimeFees->whereIn('status', OneTimeFeeStatus::open());

        if ($fees->isEmpty()) {
            return 'Keine Einmalbeiträge';
        }

        return $fees->map(fn ($fee) => $fee->description.': '.self::money((float) $fee->amount))->implode(', ');
    }

    /**
     * Regular fee (own cycle) plus open one-time fees.
     */
    public function total(Member $member): float
    {
        return $this->recurringForOwnCycle($member) + $this->openOneTime($member);
    }

    public static function money(float $amount): string
    {
        return number_format($amount, 2, ',', '.').' EUR';
    }

    private function cycleOf(Member $member): BillingCycle
    {
        return $member->billing_cycle ?? BillingCycle::Yearly;
    }

    /**
     * The active departments of the member that have a fee structure, with that fee structure.
     *
     * @return array<int, array{0: Department, 1: FeeStructure}>
     */
    private function activeFeeStructures(Member $member): array
    {
        $result = [];

        foreach ($member->activeDepartments as $department) {
            $id = $department->pivot->fee_structure_id;

            if (! $id) {
                continue;
            }

            $feeStructure = array_key_exists($id, $this->feeStructures)
                ? $this->feeStructures[$id]
                : $this->feeStructures[$id] = FeeStructure::find($id);

            if ($feeStructure) {
                $result[] = [$department, $feeStructure];
            }
        }

        return $result;
    }
}
