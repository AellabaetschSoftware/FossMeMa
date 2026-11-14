<?php

namespace Tests\Concerns;

use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Department;
use App\Models\FeeStructure;
use App\Models\Member;
use App\Models\OneTimeFee;
use App\Models\PaymentDetail;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Database\Seeders\SettingsSeeder;

/**
 * Helpers that build the records needed for billing and SEPA tests.
 */
trait CreatesBillingData
{
    // Valid test IBANs/BICs so that the SEPA library accepts them
    protected const CLUB_IBAN = 'DE89370400440532013000';

    protected const CLUB_BIC = 'COBADEFFXXX';

    protected const MEMBER_IBAN = 'DE02120300000000202051';

    protected const MEMBER_BIC = 'BYLADEM1001';

    protected const CREDITOR_ID = 'DE98ZZZ09999999999';

    private int $memberCounter = 0;

    protected function seedBaseData(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);
        $this->seed(SettingsSeeder::class);
    }

    protected function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    protected function completeClub(): Club
    {
        $club = Club::instance();
        $club->update([
            'name' => 'Testverein e.V.',
            'short_name' => 'TV',
            'iban' => self::CLUB_IBAN,
            'bic' => self::CLUB_BIC,
            'creditor_id' => self::CREDITOR_ID,
            'account_holder' => 'Testverein e.V.',
        ]);

        return $club->fresh();
    }

    protected function department(string $name = 'Fussball'): Department
    {
        return Department::forceCreate(['name' => $name]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function feeStructure(Department $department, array $overrides = []): FeeStructure
    {
        return FeeStructure::forceCreate(array_merge([
            'department_id' => $department->id,
            'name' => 'Erwachsene',
            'amount_monthly' => 10,
            'amount_quarterly' => 30,
            'amount_halfyearly' => 60,
            'amount_yearly' => 120,
            'valid_from' => '2020-01-01',
            'is_active' => true,
        ], $overrides));
    }

    /**
     * Create a member that belongs to the department with the given fee structure.
     *
     * @param  array<string, mixed>  $overrides  member attributes
     */
    protected function member(?FeeStructure $fee = null, array $overrides = []): Member
    {
        $this->memberCounter++;

        $member = Member::forceCreate(array_merge([
            'member_number' => sprintf('M-%05d', $this->memberCounter),
            'first_name' => 'Vorname'.$this->memberCounter,
            'last_name' => 'Nachname'.$this->memberCounter,
            'entry_date' => '2020-01-01',
            'status' => 'active',
            'billing_cycle' => 'yearly',
        ], $overrides));

        if ($fee) {
            $member->departments()->attach($fee->department_id, [
                'fee_structure_id' => $fee->id,
                'joined_at' => '2020-01-01',
            ]);
        }

        return $member;
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function sepaPayment(Member $member, array $overrides = []): PaymentDetail
    {
        return PaymentDetail::forceCreate(array_merge([
            'member_id' => $member->id,
            'payment_method' => 'sepa_debit',
            'account_holder' => $member->full_name,
            'iban' => self::MEMBER_IBAN,
            'bic' => self::MEMBER_BIC,
            'mandate_reference' => 'MR-'.$member->member_number,
            'mandate_date' => '2024-01-15',
            'mandate_status' => 'active',
            'is_active' => true,
        ], $overrides));
    }

    protected function payment(Member $member, string $method): PaymentDetail
    {
        return PaymentDetail::forceCreate([
            'member_id' => $member->id,
            'payment_method' => $method,
            'is_active' => true,
        ]);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function oneTimeFee(Member $member, array $overrides = []): OneTimeFee
    {
        return OneTimeFee::forceCreate(array_merge([
            'member_id' => $member->id,
            'description' => 'Aufnahmegebuehr',
            'amount' => 25,
            'fee_date' => '2026-01-10',
            'status' => 'pending',
            'created_by' => User::factory()->create()->id,
        ], $overrides));
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    protected function billingRun(array $overrides = []): BillingRun
    {
        return BillingRun::forceCreate(array_merge([
            'name' => 'Jahresbeitrag 2026',
            'billing_cycle' => 'yearly',
            'period_from' => '2026-01-01',
            'period_to' => '2026-12-31',
            'due_date' => '2026-02-01',
            'status' => 'draft',
            'include_one_time_fees' => true,
            'created_by' => User::factory()->create()->id,
        ], $overrides));
    }
}
