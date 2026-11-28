<?php

namespace Tests\Feature\Sepa;

use App\Enums\InvoiceStatus;
use App\Enums\SepaExportStatus;
use App\Enums\SepaSequenceType;
use App\Enums\SepaTransactionStatus;
use App\Models\BillingRun;
use App\Models\Club;
use App\Models\Invoice;
use App\Models\Member;
use App\Models\SepaExport;
use App\Models\SepaTransaction;
use App\Services\BillingService;
use App\Services\SepaXmlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class SepaExportTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake('local');
        $this->seedBaseData();
        $this->completeClub();
    }

    /**
     * Execute a billing run for the given members and return it.
     */
    private function executedRun(array $overrides = []): BillingRun
    {
        $run = $this->billingRun(array_merge(['status' => 'confirmed'], $overrides));
        (new BillingService)->execute($run);

        return $run->fresh();
    }

    private function sepaMember(string $mandate = 'MR-1', array $payment = [], array $member = []): Member
    {
        static $fee = null;
        $fee = $this->feeStructure($this->department('Abt'.uniqid()));
        $m = $this->member($fee, $member);
        $this->sepaPayment($m, array_merge(['mandate_reference' => $mandate], $payment));

        return $m;
    }

    private function exportFor(BillingRun $run): SepaExport
    {
        return (new SepaXmlService)->generateSepaXml($run);
    }

    public function test_missing_club_data_is_reported(): void
    {
        Club::instance()->update(['bic' => null, 'creditor_id' => null]);

        $this->assertSame(['BIC', 'Gläubiger-ID (Creditor ID)'], SepaXmlService::getMissingClubSepaData());
    }

    public function test_export_is_refused_when_club_data_is_incomplete(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        Club::instance()->update(['creditor_id' => null]);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Gläubiger-ID');

        $this->exportFor($run);
    }

    public function test_export_creates_xml_file_with_transactions(): void
    {
        $member = $this->sepaMember('MR-0001');
        $run = $this->executedRun();

        $export = $this->exportFor($run);

        $this->assertSame(SepaExportStatus::Created, $export->status);
        $this->assertSame(1, $export->transaction_count);
        $this->assertEquals(120, $export->total_amount);
        $this->assertSame('2026-02-01', $export->collection_date->toDateString());

        Storage::disk('local')->assertExists($export->file_path);
        $xml = Storage::disk('local')->get($export->file_path);
        $this->assertSame(hash('sha256', $xml), $export->file_hash);
        $this->assertStringContainsString('pain.008.001.02', $xml);
        $this->assertStringContainsString('MR-0001', $xml);
        $this->assertStringContainsString('120.00', $xml);
        $this->assertStringContainsString(self::CREDITOR_ID, $xml);
        $this->assertStringContainsString(self::MEMBER_IBAN, $xml);
        $this->assertStringContainsString($member->full_name, $xml);

        $transaction = SepaTransaction::first();
        $this->assertSame($export->id, $transaction->sepa_export_id);
        $this->assertSame($member->id, $transaction->member_id);
        $this->assertSame('MR-0001', $transaction->mandate_reference);
        $this->assertSame(SepaTransactionStatus::Pending, $transaction->status);
        $this->assertStringStartsWith('E2E-RE-', $transaction->end_to_end_id);
        $this->assertStringContainsString('Jahresbeitrag 2026', $transaction->remittance_info);
    }

    public function test_first_debit_is_frst_and_the_mandate_is_marked_as_used(): void
    {
        $member = $this->sepaMember();
        $run = $this->executedRun();
        $this->assertNull($member->activePaymentDetail->mandate_first_used_at);

        $this->exportFor($run);

        $this->assertSame(SepaSequenceType::First, SepaTransaction::first()->sequence_type);
        $this->assertNotNull($member->fresh()->activePaymentDetail->mandate_first_used_at);
    }

    public function test_mandates_that_were_used_before_are_rcur(): void
    {
        $this->sepaMember('MR-OLD', ['mandate_first_used_at' => '2025-02-01 10:00:00']);
        $this->sepaMember('MR-NEW');
        $run = $this->executedRun();

        $export = $this->exportFor($run);

        $this->assertSame(2, $export->transaction_count);
        $this->assertSame(SepaSequenceType::Recurring, SepaTransaction::where('mandate_reference', 'MR-OLD')->value('sequence_type'));
        $this->assertSame(SepaSequenceType::First, SepaTransaction::where('mandate_reference', 'MR-NEW')->value('sequence_type'));

        // One payment information block per sequence type. The SEPA library writes RCUR
        // for first debits as well (FRST is no longer required since the 2016 rulebook),
        // so the file never contains FRST; the app keeps FRST for its own bookkeeping.
        $xml = Storage::disk('local')->get($export->file_path);
        $this->assertSame(2, substr_count($xml, '<PmtInf>'));
        $this->assertSame(2, substr_count($xml, '<SeqTp>RCUR</SeqTp>'));
        $this->assertStringNotContainsString('<SeqTp>FRST</SeqTp>', $xml);
    }

    public function test_only_open_sepa_invoices_with_complete_mandate_data_are_exported(): void
    {
        $included = $this->sepaMember('MR-OK');
        $fee = $this->feeStructure($this->department('Andere'));
        $cash = $this->member($fee);
        $this->payment($cash, 'cash');
        $noMandate = $this->member($fee);
        $this->sepaPayment($noMandate, ['mandate_reference' => null]);
        $noIban = $this->member($fee);
        $this->sepaPayment($noIban, ['iban' => null]);
        $run = $this->executedRun();
        $this->assertSame(4, Invoice::count());

        $export = $this->exportFor($run);

        $this->assertSame(1, $export->transaction_count);
        $this->assertSame($included->id, SepaTransaction::first()->member_id);
    }

    public function test_paid_invoices_are_not_exported(): void
    {
        $this->sepaMember('MR-1');
        $this->sepaMember('MR-2');
        $run = $this->executedRun();
        Invoice::where('member_id', Member::orderBy('id')->first()->id)->update(['status' => 'paid']);

        $export = $this->exportFor($run);

        $this->assertSame(1, $export->transaction_count);
        $this->assertSame('MR-2', SepaTransaction::first()->mandate_reference);
    }

    public function test_export_fails_when_there_is_nothing_to_debit(): void
    {
        $fee = $this->feeStructure($this->department());
        $this->payment($this->member($fee), 'cash');
        $run = $this->executedRun();

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Keine SEPA-fähigen Rechnungen');

        try {
            $this->exportFor($run);
        } finally {
            $this->assertSame(0, SepaExport::count());
            $this->assertSame([], Storage::disk('local')->allFiles());
        }
    }

    public function test_remittance_info_is_limited_to_140_characters(): void
    {
        // 240 characters: longer than 140, but within the 255 characters of the name column (MySQL enforces the length)
        $this->sepaMember();
        $run = $this->executedRun(['name' => str_repeat('Beitrag ', 30)]);

        $this->exportFor($run);

        $this->assertLessThanOrEqual(140, strlen(SepaTransaction::first()->remittance_info));
    }

    public function test_controller_requires_an_executed_run(): void
    {
        $this->sepaMember();
        $run = $this->billingRun(['status' => 'confirmed']);
        $user = $this->userWithRole('board');

        $this->actingAs($user)->post(route('billing-runs.sepa-export', $run))->assertSessionHas('error');

        $this->assertSame(0, SepaExport::count());
    }

    public function test_controller_creates_an_export_and_shows_it(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        $user = $this->userWithRole('board');

        $response = $this->actingAs($user)->post(route('billing-runs.sepa-export', $run));

        $export = SepaExport::first();
        $response->assertRedirect(route('sepa-exports.show', $export));
        $this->assertSame($user->id, $export->created_by);
        $this->actingAs($user)->get(route('sepa-exports.show', $export))->assertOk();
        $this->actingAs($user)->get(route('sepa-exports.index'))->assertOk()->assertSee($export->file_name);
    }

    public function test_controller_reports_incomplete_club_data(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        Club::instance()->update(['iban' => null]);

        $this->actingAs($this->userWithRole('board'))
            ->post(route('billing-runs.sepa-export', $run))
            ->assertRedirect(route('billing-runs.show', $run))
            ->assertSessionHas('error');

        $this->assertSame(0, SepaExport::count());
    }

    public function test_status_transitions_follow_the_allowed_path(): void
    {
        $this->sepaMember();
        $export = $this->exportFor($this->executedRun());
        $user = $this->userWithRole('board');

        // created -> processed is not allowed
        $this->actingAs($user)->patch(route('sepa-exports.update-status', $export), ['status' => 'processed'])
            ->assertSessionHas('error');
        $this->assertSame(SepaExportStatus::Created, $export->fresh()->status);

        $this->actingAs($user)->patch(route('sepa-exports.update-status', $export), ['status' => 'submitted'])
            ->assertSessionHas('success');
        $this->assertSame(SepaExportStatus::Submitted, $export->fresh()->status);

        // submitted cannot go back
        $this->actingAs($user)->patch(route('sepa-exports.update-status', $export), ['status' => 'created'])
            ->assertSessionHas('error');
        $this->assertSame(SepaExportStatus::Submitted, $export->fresh()->status);
    }

    public function test_processing_an_export_marks_invoices_as_paid(): void
    {
        $this->sepaMember();
        $export = $this->exportFor($this->executedRun());
        $export->update(['status' => 'submitted']);

        $this->actingAs($this->userWithRole('board'))
            ->patch(route('sepa-exports.update-status', $export), ['status' => 'processed']);

        $this->assertSame(SepaExportStatus::Processed, $export->fresh()->status);
        $this->assertSame(SepaTransactionStatus::Success, SepaTransaction::first()->status);
        $invoice = Invoice::first();
        $this->assertSame(InvoiceStatus::Paid, $invoice->status);
        $this->assertEquals($invoice->total_amount, $invoice->paid_amount);
        $this->assertSame(now()->toDateString(), $invoice->paid_date->toDateString());
    }

    public function test_rejecting_an_export_leaves_invoices_open(): void
    {
        $this->sepaMember();
        $export = $this->exportFor($this->executedRun());
        $export->update(['status' => 'submitted']);

        $this->actingAs($this->userWithRole('board'))
            ->patch(route('sepa-exports.update-status', $export), ['status' => 'rejected']);

        $this->assertSame(SepaExportStatus::Rejected, $export->fresh()->status);
        $this->assertSame(InvoiceStatus::Open, Invoice::first()->status);
    }

    public function test_download_moves_a_created_export_to_downloaded(): void
    {
        $this->sepaMember();
        $export = $this->exportFor($this->executedRun());

        $response = $this->actingAs($this->userWithRole('board'))->get(route('sepa-exports.download', $export));

        $response->assertOk();
        $this->assertStringContainsString('application/xml', $response->headers->get('Content-Type'));
        $export->refresh();
        $this->assertSame(SepaExportStatus::Downloaded, $export->status);
        $this->assertNotNull($export->downloaded_at);
    }

    public function test_users_without_export_permission_cannot_export(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        $export = $this->exportFor($run);
        $user = $this->userWithRole('department_head');

        $this->actingAs($user)->post(route('billing-runs.sepa-export', $run))->assertForbidden();
        $this->actingAs($user)->patch(route('sepa-exports.update-status', $export), ['status' => 'submitted'])->assertForbidden();
        $this->actingAs($user)->get(route('sepa-exports.download', $export))->assertForbidden();
        $this->assertSame(SepaExportStatus::Created, $export->fresh()->status);
    }

    public function test_the_same_run_cannot_be_exported_twice(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        $this->exportFor($run);

        try {
            $this->exportFor($run);
            $this->fail('A second export would debit every member twice.');
        } catch (\RuntimeException $e) {
            $this->assertStringContainsString('existiert bereits ein SEPA-Export', $e->getMessage());
        }

        $this->assertSame(1, SepaExport::count());
        $this->assertSame(1, SepaTransaction::count());
    }

    public function test_a_rejected_export_can_be_replaced(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        $first = $this->exportFor($run);
        $first->update(['status' => 'rejected']);

        $second = $this->exportFor($run);

        $this->assertNotSame($first->id, $second->id);
        $this->assertSame(2, SepaExport::where('billing_run_id', $run->id)->count());
    }

    public function test_controller_refuses_a_second_export(): void
    {
        $this->sepaMember();
        $run = $this->executedRun();
        $user = $this->userWithRole('board');

        $this->actingAs($user)->post(route('billing-runs.sepa-export', $run));
        $this->actingAs($user)->post(route('billing-runs.sepa-export', $run))
            ->assertRedirect(route('billing-runs.show', $run))
            ->assertSessionHas('error');

        $this->assertSame(1, SepaExport::count());
    }
}
