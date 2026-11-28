<?php

namespace Tests\Feature;

use App\Enums\MemberStatus;
use App\Enums\PaymentMethod;
use App\Models\FeeStructure;
use App\Models\Member;
use App\Models\PaymentDetail;
use App\Services\MemberService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * What happens when a member is saved: member data, payment details and department assignments.
 * Written before the controller logic moved into MemberService, so the behavior stays the same.
 */
class MemberSaveTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /** @param array<string, mixed> $overrides */
    private function payload(array $overrides = []): array
    {
        return array_merge([
            'first_name' => 'Erika',
            'last_name' => 'Muster',
            'entry_date' => '2024-03-01',
            'status' => 'active',
            'billing_cycle' => 'yearly',
            'payment_method' => 'sepa_debit',
            'account_holder' => 'Erika Muster',
            'iban' => 'DE02 1203 0000 0000 2020 51',
            'bic' => 'BYLADEM1001',
            'mandate_reference' => 'MR-1',
            'mandate_date' => '2024-03-01',
        ], $overrides);
    }

    /** @return array{department_id: int, fee_structure_id: int, joined_at: string} */
    private function assignment(FeeStructure $fee, string $joined = '2024-05-01'): array
    {
        return ['department_id' => $fee->department_id, 'fee_structure_id' => $fee->id, 'joined_at' => $joined];
    }

    // ---- create -----------------------------------------------------------------------------

    public function test_creating_a_member_stores_payment_details_departments_and_the_creator(): void
    {
        $user = $this->userWithRole('board');
        $fee = $this->feeStructure($this->department());

        $this->actingAs($user)->post(route('members.store'), $this->payload([
            'member_number' => 'M-5001',
            'departments' => [$this->assignment($fee)],
        ]))->assertRedirect(route('members.index'));

        $member = Member::where('member_number', 'M-5001')->firstOrFail();
        $this->assertSame($user->id, $member->created_by);
        $this->assertSame($user->id, $member->updated_by);

        $payment = $member->activePaymentDetail;
        $this->assertSame('DE02120300000000202051', $payment->iban, 'spaces are removed from the IBAN');
        $this->assertSame('active', $payment->mandate_status);
        $this->assertTrue($payment->is_active);

        $this->assertSame([$fee->department_id], $member->activeDepartments->pluck('id')->all());
        $this->assertSame($fee->id, $member->departments()->first()->pivot->fee_structure_id);
    }

    public function test_a_member_without_sepa_has_no_mandate_status(): void
    {
        $this->actingAs($this->userWithRole('board'))->post(route('members.store'), $this->payload([
            'member_number' => 'M-5002', 'payment_method' => 'cash', 'iban' => null, 'bic' => null,
            'mandate_reference' => null, 'mandate_date' => null,
        ]))->assertRedirect();

        $payment = Member::where('member_number', 'M-5002')->firstOrFail()->activePaymentDetail;
        $this->assertSame(PaymentMethod::Cash, $payment->payment_method);
        $this->assertNull($payment->mandate_status);
        $this->assertNull($payment->iban);
    }

    public function test_the_member_number_cannot_be_chosen_on_update(): void
    {
        $member = $this->member();
        $this->sepaPayment($member);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'member_number' => 'M-HACK',
        ]))->assertRedirect();

        $this->assertNotSame('M-HACK', $member->fresh()->member_number);
    }

    // ---- update: payment details --------------------------------------------------------------

    public function test_updating_changes_the_active_payment_detail_instead_of_adding_one(): void
    {
        $member = $this->member();
        $this->sepaPayment($member);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'payment_method' => 'bank_transfer', 'iban' => null, 'mandate_reference' => null, 'mandate_date' => null,
        ]))->assertRedirect();

        $this->assertSame(1, PaymentDetail::where('member_id', $member->id)->count());
        $payment = $member->fresh()->activePaymentDetail;
        $this->assertSame(PaymentMethod::BankTransfer, $payment->payment_method);
        $this->assertNull($payment->mandate_status);
    }

    public function test_updating_a_member_without_payment_details_creates_them(): void
    {
        $member = $this->member();

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload())->assertRedirect();

        $this->assertSame(PaymentMethod::SepaDebit, $member->fresh()->activePaymentDetail->payment_method);
    }

    public function test_exit_data_is_saved_on_update(): void
    {
        $member = $this->member();
        $this->sepaPayment($member);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'status' => 'exited', 'exit_date' => '2025-06-30', 'exit_reason' => 'Umzug',
        ]))->assertRedirect();

        $member->refresh();
        $this->assertSame(MemberStatus::Exited, $member->status);
        $this->assertSame('2025-06-30', $member->exit_date->toDateString());
        $this->assertSame('Umzug', $member->exit_reason);
    }

    // ---- update: departments --------------------------------------------------------------------

    public function test_updating_adds_new_departments_and_keeps_existing_ones(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $tennis = $this->feeStructure($this->department('Tennis'));
        $member = $this->member($soccer);
        $this->sepaPayment($member);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'departments' => [$this->assignment($soccer, '2020-01-01'), $this->assignment($tennis)],
        ]))->assertRedirect();

        $this->assertEqualsCanonicalizing(
            [$soccer->department_id, $tennis->department_id],
            $member->fresh()->activeDepartments->pluck('id')->all()
        );
    }

    public function test_updating_changes_the_fee_structure_of_an_existing_assignment(): void
    {
        $department = $this->department('Fußball');
        $cheap = $this->feeStructure($department, ['name' => 'Kinder']);
        $normal = $this->feeStructure($department, ['name' => 'Erwachsene']);
        $member = $this->member($cheap);
        $this->sepaPayment($member);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'departments' => [$this->assignment($normal, '2021-02-01')],
        ]))->assertRedirect();

        $pivot = $member->fresh()->departments()->where('departments.id', $department->id)->first()->pivot;
        $this->assertSame($normal->id, $pivot->fee_structure_id);
        $this->assertSame('2021-02-01', substr((string) $pivot->joined_at, 0, 10));
        $this->assertNull($pivot->left_at);
    }

    public function test_removing_all_departments_marks_them_as_left_today(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $member = $this->member($soccer);
        $this->sepaPayment($member);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload())->assertRedirect();

        $member->refresh();
        $this->assertCount(0, $member->activeDepartments);
        $this->assertSame(now()->toDateString(), substr((string) $member->departments()->first()->pivot->left_at, 0, 10));
    }

    public function test_a_department_the_member_left_earlier_becomes_active_again_when_added_back(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $member = $this->member($soccer);
        $this->sepaPayment($member);
        $member->departments()->updateExistingPivot($soccer->department_id, ['left_at' => '2024-12-31']);
        $this->assertCount(0, $member->fresh()->activeDepartments);

        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'departments' => [$this->assignment($soccer, '2025-03-01')],
        ]))->assertRedirect();

        $this->assertSame([$soccer->department_id], $member->fresh()->activeDepartments->pluck('id')->all());
    }

    public function test_saving_again_keeps_the_original_leaving_date_of_a_department(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $tennis = $this->feeStructure($this->department('Tennis'));
        $member = $this->member($soccer);
        $this->sepaPayment($member);
        $member->departments()->updateExistingPivot($soccer->department_id, ['left_at' => '2024-12-31']);
        $member->departments()->attach($tennis->department_id, ['fee_structure_id' => $tennis->id, 'joined_at' => '2025-01-01']);

        // The form only shows (and therefore submits) the active department, here: tennis
        $this->actingAs($this->userWithRole('board'))->put(route('members.update', $member), $this->payload([
            'departments' => [$this->assignment($tennis, '2025-01-01')],
        ]))->assertRedirect();

        $left = $member->fresh()->departments()->where('departments.id', $soccer->department_id)->first();
        $this->assertSame('2024-12-31', substr((string) $left->pivot->left_at, 0, 10), 'the leaving date of an old assignment is history');
    }

    // ---- consistency ------------------------------------------------------------------------------

    public function test_nothing_is_saved_when_a_step_fails(): void
    {
        $this->expectException(\Throwable::class);

        try {
            app(MemberService::class)->create(
                $this->payload(['member_number' => 'M-7000', 'departments' => [['department_id' => 999999, 'fee_structure_id' => 999999, 'joined_at' => '2024-01-01']]]),
                $this->userWithRole('board')
            );
        } finally {
            $this->assertDatabaseMissing('members', ['member_number' => 'M-7000']);
            $this->assertDatabaseMissing('payment_details', ['account_holder' => 'Erika Muster']);
        }
    }
}
