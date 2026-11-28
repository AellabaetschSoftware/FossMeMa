<?php

namespace Tests\Feature\Billing;

use App\Enums\BillingRunStatus;
use App\Enums\InvoiceItemType;
use App\Enums\InvoiceStatus;
use App\Enums\OneTimeFeeStatus;
use App\Enums\PaymentMethod;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\Member;
use App\Models\OneTimeFee;
use App\Models\Setting;
use App\Services\BillingService;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class BillingServiceTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    private BillingService $service;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
        $this->service = new BillingService;
    }

    public function test_preview_bills_active_members_with_the_matching_cycle(): void
    {
        $fee = $this->feeStructure($this->department());
        $included = $this->member($fee);
        $this->member($fee, ['status' => 'exited']);
        $this->member($fee, ['status' => 'passive']);
        $this->member($fee, ['billing_cycle' => 'monthly']);

        $preview = $this->service->generatePreview($this->billingRun());

        $this->assertCount(1, $preview['members']);
        $this->assertSame($included->id, $preview['members'][0]['member']->id);
        $this->assertSame(1, $preview['totals']['total_members']);
        $this->assertEquals(120, $preview['totals']['total_amount']);
    }

    public function test_members_who_join_after_the_period_are_not_billed(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->member($fee, ['entry_date' => '2027-01-01']);
        $onLastDay = $this->member($fee, ['entry_date' => '2026-12-31']);

        $preview = $this->service->generatePreview($this->billingRun());

        $this->assertCount(1, $preview['members']);
        $this->assertSame($onLastDay->id, $preview['members'][0]['member']->id);
    }

    public function test_amount_depends_on_the_billing_cycle(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->member($fee, ['billing_cycle' => 'quarterly']);

        $preview = $this->service->generatePreview($this->billingRun([
            'billing_cycle' => 'quarterly',
            'period_from' => '2026-01-01',
            'period_to' => '2026-03-31',
        ]));

        $this->assertEquals(30, $preview['totals']['total_amount']);
        $this->assertSame(InvoiceItemType::MembershipFee, $preview['members'][0]['items'][0]['type']);
        $this->assertStringContainsString('(01/2026-03/2026)', $preview['members'][0]['items'][0]['description']);
    }

    public function test_one_fee_item_is_created_per_department(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $tennis = $this->feeStructure($this->department('Tennis'), ['amount_yearly' => 80, 'name' => 'Jugend']);
        $member = $this->member($soccer);
        $member->departments()->attach($tennis->department_id, [
            'fee_structure_id' => $tennis->id,
            'joined_at' => '2020-01-01',
        ]);

        $preview = $this->service->generatePreview($this->billingRun());

        $this->assertCount(2, $preview['members'][0]['items']);
        $this->assertEquals(200, $preview['members'][0]['total_amount']);
    }

    public function test_departments_the_member_has_left_are_not_billed(): void
    {
        $soccer = $this->feeStructure($this->department('Fußball'));
        $tennis = $this->feeStructure($this->department('Tennis'), ['amount_yearly' => 80]);
        $member = $this->member($soccer);
        $member->departments()->attach($tennis->department_id, [
            'fee_structure_id' => $tennis->id,
            'joined_at' => '2020-01-01',
            'left_at' => '2025-06-30',
        ]);

        $preview = $this->service->generatePreview($this->billingRun());

        $this->assertCount(1, $preview['members'][0]['items']);
        $this->assertEquals(120, $preview['totals']['total_amount']);
    }

    public function test_inactive_and_zero_fee_structures_are_skipped(): void
    {
        $department = $this->department();
        $inactive = $this->feeStructure($department, ['is_active' => false]);
        $free = $this->feeStructure($department, ['name' => 'Ehrenmitglied', 'amount_yearly' => 0]);
        $this->member($inactive);
        $this->member($free);

        $preview = $this->service->generatePreview($this->billingRun());

        $this->assertSame([], $preview['members']);
        $this->assertSame(0, $preview['totals']['total_members']);
    }

    public function test_one_time_fees_are_included_only_when_enabled(): void
    {
        $fee = $this->feeStructure($this->department());
        $member = $this->member($fee);
        $this->oneTimeFee($member, ['amount' => 25]);
        $this->oneTimeFee($member, ['description' => 'Schluessel', 'amount' => 10, 'status' => 'invoiced']);
        $this->oneTimeFee($member, ['description' => 'Storniert', 'amount' => 99, 'status' => 'cancelled']);

        $with = $this->service->generatePreview($this->billingRun(['include_one_time_fees' => true]));
        $without = $this->service->generatePreview($this->billingRun(['include_one_time_fees' => false]));

        $this->assertEquals(145, $with['totals']['total_amount']);
        $this->assertCount(2, $with['members'][0]['items']);
        $this->assertEquals(120, $without['totals']['total_amount']);
    }

    public function test_member_with_only_a_one_time_fee_is_billed(): void
    {
        $member = $this->member();
        $this->oneTimeFee($member, ['amount' => 25]);

        $preview = $this->service->generatePreview($this->billingRun());

        $this->assertCount(1, $preview['members']);
        $this->assertEquals(25, $preview['totals']['total_amount']);
    }

    public function test_totals_are_split_by_payment_method(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->sepaPayment($this->member($fee));
        $this->payment($this->member($fee), 'cash');
        $this->payment($this->member($fee), 'bank_transfer');
        // No payment details at all counts as bank transfer
        $this->member($fee);

        $totals = $this->service->generatePreview($this->billingRun())['totals'];

        $this->assertSame(4, $totals['total_members']);
        $this->assertEquals(480, $totals['total_amount']);
        $this->assertEquals(120, $totals['total_sepa_amount']);
        $this->assertEquals(120, $totals['total_cash_amount']);
        $this->assertEquals(240, $totals['total_transfer_amount']);
    }

    public function test_execute_creates_invoices_with_items_and_updates_the_run(): void
    {
        $fee = $this->feeStructure($this->department());
        $member = $this->member($fee);
        $this->sepaPayment($member);
        $oneTime = $this->oneTimeFee($member, ['amount' => 25]);
        $run = $this->billingRun(['status' => 'confirmed']);

        $this->service->execute($run);

        $run->refresh();
        $this->assertSame(BillingRunStatus::Executed, $run->status);
        $this->assertSame(now()->toDateString(), $run->execution_date->toDateString());
        $this->assertSame(1, $run->total_members);
        $this->assertEquals(145, $run->total_amount);
        $this->assertEquals(145, $run->total_sepa_amount);

        $invoice = Invoice::first();
        $this->assertSame($run->id, $invoice->billing_run_id);
        $this->assertSame($member->id, $invoice->member_id);
        $this->assertSame(InvoiceStatus::Open, $invoice->status);
        $this->assertSame(PaymentMethod::SepaDebit, $invoice->payment_method);
        $this->assertSame('2026-02-01', $invoice->due_date->toDateString());
        $this->assertEquals(145, $invoice->total_amount);

        $this->assertSame(2, InvoiceItem::count());
        $membershipItem = InvoiceItem::where('type', 'membership_fee')->first();
        $this->assertSame($fee->id, $membershipItem->fee_structure_id);
        $this->assertSame('2026-01-01', $membershipItem->period_from->toDateString());

        $oneTime->refresh();
        $this->assertSame(OneTimeFeeStatus::Invoiced, $oneTime->status);
        $this->assertSame($invoice->id, $oneTime->invoice_id);
    }

    public function test_invoice_numbers_follow_the_configured_format_and_count_up(): void
    {
        Setting::set('billing', 'invoice_number_format', 'RE-{YEAR}-{NUM}');
        Setting::set('billing', 'invoice_number_next', '7', 'integer');
        $fee = $this->feeStructure($this->department());
        $this->member($fee);
        $this->member($fee);

        $this->service->execute($this->billingRun(['status' => 'confirmed']));

        $numbers = Invoice::orderBy('id')->pluck('invoice_number')->all();
        $this->assertSame(['RE-'.date('Y').'-0007', 'RE-'.date('Y').'-0008'], $numbers);
        $this->assertSame(9, Setting::get('billing', 'invoice_number_next'));
    }

    public function test_execute_rolls_back_everything_when_it_fails(): void
    {
        $fee = $this->feeStructure($this->department());
        $first = $this->member($fee);
        $this->member($fee);
        $this->oneTimeFee($first, ['amount' => 25]);

        // The second invoice number collides with the first one, which violates the unique index
        Setting::set('billing', 'invoice_number_format', 'FIXED');
        $run = $this->billingRun(['status' => 'confirmed']);

        try {
            $this->service->execute($run);
            $this->fail('Expected the duplicate invoice number to abort the run.');
        } catch (QueryException) {
            // expected
        }

        $this->assertSame(0, Invoice::count());
        $this->assertSame(0, InvoiceItem::count());
        $this->assertSame(BillingRunStatus::Confirmed, $run->fresh()->status);
        $this->assertSame(OneTimeFeeStatus::Pending, OneTimeFee::first()->status);
    }

    public function test_counters_keep_their_integer_type_when_incremented(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->member($fee);

        $this->service->execute($this->billingRun(['status' => 'confirmed']));
        Member::generateMemberNumber();

        $this->assertSame('integer', Setting::where('key', 'invoice_number_next')->value('type'));
        $this->assertSame('integer', Setting::where('key', 'member_number_next')->value('type'));
    }
}
