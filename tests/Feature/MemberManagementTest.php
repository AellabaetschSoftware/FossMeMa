<?php

namespace Tests\Feature;

use App\Enums\AuditAction;
use App\Enums\PaymentMethod;
use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Member;
use App\Models\PaymentDetail;
use App\Models\Setting;
use App\Rules\ValidIban;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class MemberManagementTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    /**
     * @return array<string, mixed>
     */
    private function memberPayload(array $overrides = []): array
    {
        return array_merge([
            'member_number' => 'M-99999',
            'first_name' => 'Erika',
            'last_name' => 'Muster',
            'entry_date' => '2024-03-01',
            'status' => 'active',
            'billing_cycle' => 'yearly',
            'payment_method' => 'sepa_debit',
            'account_holder' => 'Erika Muster',
            'iban' => 'DE02 1203 0000 0000 2020 51',
            'bic' => 'BYLADEM1001',
            'mandate_reference' => 'MR-99999',
            'mandate_date' => '2024-03-01',
        ], $overrides);
    }

    // ---- IBAN rule and payment data -------------------------------------------------

    public function test_iban_rule_accepts_valid_ibans_with_or_without_spaces(): void
    {
        foreach (['DE89370400440532013000', 'DE89 3704 0044 0532 0130 00', null, ''] as $iban) {
            $this->assertTrue(Validator::make(['iban' => $iban], ['iban' => [new ValidIban]])->passes(), (string) $iban);
        }
    }

    public function test_iban_rule_rejects_invalid_ibans(): void
    {
        foreach (['DE89370400440532013001', 'DE00', 'not-an-iban', 'XX89370400440532013000'] as $iban) {
            $this->assertTrue(Validator::make(['iban' => $iban], ['iban' => [new ValidIban]])->fails(), $iban);
        }
    }

    public function test_iban_and_bic_are_stored_encrypted_and_read_decrypted(): void
    {
        $member = $this->member();
        $payment = $this->sepaPayment($member);

        $raw = DB::table('payment_details')->where('id', $payment->id)->first();
        $this->assertNotSame(self::MEMBER_IBAN, $raw->iban);
        $this->assertStringNotContainsString('DE02', $raw->iban);
        $this->assertNotSame(self::MEMBER_BIC, $raw->bic);

        $fresh = PaymentDetail::find($payment->id);
        $this->assertSame(self::MEMBER_IBAN, $fresh->iban);
        $this->assertSame(self::MEMBER_BIC, $fresh->bic);
        $this->assertSame('DE02 1203 0000 0000 2020 51', $fresh->formatted_iban);
    }

    public function test_masked_iban_hides_everything_but_the_ends(): void
    {
        $payment = $this->sepaPayment($this->member());

        $masked = $payment->fresh()->masked_iban;

        $this->assertStringStartsWith('DE02 ', $masked);
        $this->assertStringEndsWith('2051', str_replace(' ', '', $masked));
        $this->assertStringNotContainsString('1203', $masked);
        $this->assertStringContainsString('****', $masked);
    }

    public function test_the_club_iban_is_stored_encrypted_too(): void
    {
        $club = $this->completeClub();

        $this->assertSame(self::CLUB_IBAN, $club->iban);
        $this->assertNotSame(self::CLUB_IBAN, DB::table('club')->value('iban'));
    }

    // ---- Creating and updating members ----------------------------------------------

    public function test_member_can_be_created_with_payment_details_and_department(): void
    {
        $department = $this->department();
        $fee = $this->feeStructure($department);
        $user = $this->userWithRole('board');

        $this->actingAs($user)->post(route('members.store'), $this->memberPayload([
            'departments' => [['department_id' => $department->id, 'fee_structure_id' => $fee->id, 'joined_at' => '2024-03-01']],
        ]))->assertRedirect();

        $member = Member::where('member_number', 'M-99999')->first();
        $this->assertNotNull($member);
        $this->assertSame($user->id, $member->created_by);
        $this->assertSame(self::MEMBER_IBAN, $member->activePaymentDetail->iban, 'spaces are stripped before saving');
        $this->assertSame(PaymentMethod::SepaDebit, $member->activePaymentDetail->payment_method);
        $this->assertSame([$department->id], $member->activeDepartments->pluck('id')->all());
    }

    public function test_member_creation_validates_the_input(): void
    {
        $this->actingAs($this->userWithRole('board'))
            ->post(route('members.store'), $this->memberPayload([
                'first_name' => '',
                'iban' => 'DE89370400440532013001',
                'status' => 'unknown',
                'date_of_birth' => now()->addDay()->toDateString(),
            ]))
            ->assertSessionHasErrors(['first_name', 'iban', 'status', 'date_of_birth']);

        $this->assertSame(0, Member::count());
    }

    public function test_member_numbers_must_be_unique(): void
    {
        $this->member(null, ['member_number' => 'M-99999']);

        $this->actingAs($this->userWithRole('board'))
            ->post(route('members.store'), $this->memberPayload())
            ->assertSessionHasErrors('member_number');
    }

    public function test_member_numbers_are_generated_from_the_settings(): void
    {
        Setting::set('member', 'member_number_prefix', 'TSV-');
        Setting::set('member', 'member_number_digits', '5');
        Setting::set('member', 'member_number_next', '1042');

        $this->assertSame('TSV-01042', Member::generateMemberNumber());
        $this->assertSame('TSV-01043', Member::generateMemberNumber());
        $this->assertSame(1044, Setting::get('member', 'member_number_next'));
    }

    public function test_members_can_be_updated_and_departments_are_synced(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $tennis = $this->feeStructure($this->department('Tennis'));
        $member = $this->member($soccer);
        $this->sepaPayment($member);
        $user = $this->userWithRole('board');

        $this->actingAs($user)->put(route('members.update', $member), $this->memberPayload([
            'member_number' => $member->member_number,
            'first_name' => 'Geaendert',
            'departments' => [['department_id' => $tennis->department_id, 'fee_structure_id' => $tennis->id, 'joined_at' => '2024-05-01']],
        ]))->assertRedirect();

        $member->refresh();
        $this->assertSame('Geaendert', $member->first_name);
        $this->assertSame($user->id, $member->updated_by);
        $this->assertSame([$tennis->department_id], $member->activeDepartments->pluck('id')->all());

        // The removed department is kept as history with a leaving date
        $left = $member->departments()->where('departments.id', $soccer->department_id)->first();
        $this->assertNotNull($left->pivot->left_at);
    }

    public function test_deleting_a_member_is_a_soft_delete_and_needs_the_permission(): void
    {
        $member = $this->member();

        $this->actingAs($this->userWithRole('board'))->delete(route('members.destroy', $member))->assertForbidden();
        $this->assertNotNull(Member::find($member->id));

        $this->actingAs($this->userWithRole('admin'))->delete(route('members.destroy', $member))->assertRedirect(route('members.index'));

        $this->assertNull(Member::find($member->id));
        $this->assertNotNull(Member::withTrashed()->find($member->id));
    }

    public function test_member_list_filters_by_search_status_and_department(): void
    {
        $fee = $this->feeStructure($this->department('Fußball'));
        $this->member($fee, ['first_name' => 'Anna', 'last_name' => 'Alpha']);
        $this->member(null, ['first_name' => 'Bernd', 'last_name' => 'Beta', 'status' => 'exited']);
        $user = $this->userWithRole('board');

        $this->actingAs($user)->get(route('members.index', ['search' => 'Alpha']))
            ->assertSee('Alpha')->assertDontSee('Beta');
        $this->actingAs($user)->get(route('members.index', ['status' => 'exited']))
            ->assertSee('Beta')->assertDontSee('Alpha');
        $this->actingAs($user)->get(route('members.index', ['department' => $fee->department->uuid]))
            ->assertSee('Alpha')->assertDontSee('Beta');
    }

    // ---- Departments ----------------------------------------------------------------

    public function test_a_department_with_active_members_cannot_be_deleted(): void
    {
        $department = $this->department();
        $this->member($this->feeStructure($department));
        $admin = $this->userWithRole('admin');

        $this->actingAs($admin)->delete(route('departments.destroy', $department))->assertSessionHas('error');

        $this->assertNotNull(Department::find($department->id));
    }

    public function test_an_empty_department_can_be_deleted(): void
    {
        $department = $this->department();

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('departments.destroy', $department))
            ->assertSessionHas('success');

        $this->assertNull(Department::find($department->id));
    }

    public function test_members_who_left_the_department_do_not_block_its_deletion(): void
    {
        $department = $this->department();
        $member = $this->member($this->feeStructure($department));
        $member->departments()->updateExistingPivot($department->id, ['left_at' => '2025-12-31']);

        $this->actingAs($this->userWithRole('admin'))
            ->delete(route('departments.destroy', $department))
            ->assertSessionHas('success');
    }

    // ---- Audit log ------------------------------------------------------------------

    public function test_bank_details_never_appear_in_the_audit_log(): void
    {
        $member = $this->member();
        $this->sepaPayment($member);

        $payment = PaymentDetail::first();
        $payment->update(['iban' => 'DE89370400440532013000', 'bic' => 'COBADEFFXXX', 'bank_name' => 'Testbank']);

        $logged = json_encode(AuditLog::all()->map->getAttributes()->all());
        $this->assertStringNotContainsString('DE02', $logged);
        $this->assertStringNotContainsString('DE89', $logged);
        $this->assertStringNotContainsString('BYLADEM', $logged);
        $this->assertStringNotContainsString('COBADEF', $logged);
        $this->assertStringContainsString('Testbank', $logged);
    }

    public function test_changes_to_members_are_audited_with_old_and_new_values(): void
    {
        $member = $this->member(null, ['first_name' => 'Alt']);
        $user = $this->userWithRole('board');
        AuditLog::query()->delete();

        $this->actingAs($user);
        $member->update(['first_name' => 'Neu']);

        $log = AuditLog::first();
        $this->assertSame(AuditAction::Updated, $log->action);
        $this->assertSame($user->id, $log->user_id);
        $this->assertSame(['first_name' => 'Alt'], $log->old_values);
        $this->assertSame(['first_name' => 'Neu'], $log->new_values);
    }
}
