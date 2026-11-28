<?php

namespace Tests\Feature;

use App\Enums\BillingRunStatus;
use App\Enums\InvoiceStatus;
use App\Enums\OneTimeFeeStatus;
use App\Enums\SepaExportStatus;
use App\Models\BillingRun;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Models\SepaExport;
use App\Models\User;
use App\Services\BillingService;
use App\Services\SepaXmlService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

/**
 * The status fields of billing runs, invoices, one-time fees and SEPA exports are enums. A view that still
 * compared them with strings would show nothing instead of failing, so these tests look at what the pages show.
 */
class StatusViewsTest extends TestCase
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

    private function admin(): User
    {
        return $this->userWithRole('admin');
    }

    // ---- billing runs -----------------------------------------------------------------------------

    public function test_the_billing_run_list_shows_the_status_and_keeps_the_filter(): void
    {
        $this->billingRun(['name' => 'Lauf Entwurf', 'status' => 'draft']);
        $this->billingRun(['name' => 'Lauf Fertig', 'status' => 'executed']);

        $html = $this->actingAs($this->admin())->get(route('billing-runs.index', ['status' => 'executed']))->assertOk()->getContent();

        $this->assertMatchesRegularExpression('/<option value="executed"\s+selected/', $html);
        foreach (BillingRunStatus::cases() as $status) {
            $this->assertStringContainsString('value="'.$status->value.'"', $html);
        }
        $this->assertStringContainsString('Lauf Fertig', $html);
        $this->assertStringNotContainsString('Lauf Entwurf', $html, 'the filter is applied');
        $this->assertStringContainsString('Ausgeführt', $html);
    }

    public function test_each_billing_run_status_offers_exactly_its_actions(): void
    {
        $expected = [
            'draft' => ['billing-runs.preview', 'billing-runs.cancel'],
            'preview' => ['billing-runs.confirm', 'billing-runs.cancel'],
            'confirmed' => ['billing-runs.execute', 'billing-runs.cancel'],
            'executed' => ['billing-runs.sepa-export'],
            'cancelled' => [],
        ];
        $allActions = ['billing-runs.preview', 'billing-runs.confirm', 'billing-runs.execute', 'billing-runs.sepa-export', 'billing-runs.cancel'];

        foreach ($expected as $status => $offered) {
            $run = $this->billingRun(['status' => $status]);
            $response = $this->actingAs($this->admin())->get(route('billing-runs.show', $run))->assertOk();

            foreach ($allActions as $action) {
                $url = route($action, $run);
                in_array($action, $offered, true)
                    ? $response->assertSee($url, false)
                    : $response->assertDontSee($url, false);
            }
        }
    }

    public function test_the_progress_shows_the_steps_and_the_cancelled_notice(): void
    {
        $preview = $this->billingRun(['status' => 'preview']);
        $html = $this->actingAs($this->admin())->get(route('billing-runs.show', $preview))->assertOk()->getContent();
        foreach (BillingRunStatus::steps() as $step) {
            $this->assertStringContainsString($step->label(), $html);
        }
        // Draft is behind the preview: one finished step (checkmark), the preview is the active one
        $this->assertSame(1, substr_count($html, 'rounded-full bg-green-500 text-white'));
        $this->assertSame(1, substr_count($html, 'rounded-full bg-brand-600 text-white'));

        $cancelled = $this->billingRun(['status' => 'cancelled']);
        $response = $this->actingAs($this->admin())->get(route('billing-runs.show', $cancelled))->assertOk();
        $response->assertSee('Storniert');
        $this->assertSame(0, substr_count($response->getContent(), 'rounded-full bg-brand-600 text-white'), 'a cancelled run has no active step');
    }

    public function test_the_workflow_still_runs_through_the_pages(): void
    {
        $this->sepaPayment($this->member($this->feeStructure($this->department())));
        $run = $this->billingRun();
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('billing-runs.preview', $run))->assertRedirect();
        $this->actingAs($admin)->post(route('billing-runs.confirm', $run))->assertRedirect();
        $this->actingAs($admin)->post(route('billing-runs.execute', $run))->assertRedirect();

        $this->assertSame(BillingRunStatus::Executed, $run->fresh()->status);
        $this->actingAs($admin)->get(route('billing-runs.show', $run))->assertOk()->assertSee(route('billing-runs.sepa-export', $run), false);
    }

    // ---- invoices -----------------------------------------------------------------------------------

    private function invoice(BillingRun $run, string $status, string $number): Invoice
    {
        $invoice = Invoice::create([
            'billing_run_id' => $run->id, 'member_id' => $this->member()->id, 'invoice_number' => $number,
            'total_amount' => 50, 'status' => $status, 'payment_method' => 'sepa_debit', 'due_date' => '2026-02-01',
        ]);
        InvoiceItem::create(['invoice_id' => $invoice->id, 'type' => 'membership_fee', 'description' => 'Beitrag', 'amount' => 50]);
        InvoiceItem::create(['invoice_id' => $invoice->id, 'type' => 'one_time_fee', 'description' => 'Aufnahme', 'amount' => 0]);

        return $invoice;
    }

    public function test_invoices_show_their_status_badge_in_the_list_and_on_the_run_page(): void
    {
        $run = $this->billingRun(['status' => 'executed']);
        $this->invoice($run, 'open', 'RE-OPEN');
        $this->invoice($run, 'paid', 'RE-PAID');
        $this->invoice($run, 'overdue', 'RE-LATE');
        $this->invoice($run, 'refunded', 'RE-BACK');

        foreach ([route('billing-runs.invoices', $run), route('billing-runs.show', $run)] as $url) {
            $html = $this->actingAs($this->admin())->get($url)->assertOk()->getContent();

            foreach (InvoiceStatus::cases() as $status) {
                if (in_array($status, [InvoiceStatus::Partial, InvoiceStatus::Cancelled], true)) {
                    continue; // no invoice in this state above
                }
                $this->assertStringContainsString($status->label(), $html, "$url shows {$status->label()}");
            }
        }
    }

    public function test_the_invoice_page_shows_the_status_and_the_type_of_each_item(): void
    {
        $run = $this->billingRun(['status' => 'executed']);
        $invoice = $this->invoice($run, 'paid', 'RE-DETAIL');

        $this->actingAs($this->admin())->get(route('billing-runs.invoice-detail', [$run, $invoice]))
            ->assertOk()
            ->assertSee('Bezahlt')
            ->assertSee('Mitgliedsbeitrag')
            ->assertSee('Einmalige Gebühr');
    }

    // ---- one-time fees ------------------------------------------------------------------------------

    public function test_one_time_fees_show_the_status_and_only_open_ones_can_be_edited(): void
    {
        $member = $this->member();
        $open = $this->oneTimeFee($member, ['description' => 'Offene Gebuehr', 'status' => 'pending']);
        $billed = $this->oneTimeFee($member, ['description' => 'Abgerechnete Gebuehr', 'status' => 'invoiced']);

        $response = $this->actingAs($this->admin())->get(route('one-time-fees.index'))->assertOk();

        $response->assertSeeInOrder(['Offene Gebuehr', 'Offen']);
        $response->assertSeeInOrder(['Abgerechnete Gebuehr', 'Abgerechnet']);
        $response->assertSee(route('one-time-fees.edit', $open), false);
        $response->assertDontSee(route('one-time-fees.edit', $billed), false);

        $filtered = $this->actingAs($this->admin())->get(route('one-time-fees.index', ['status' => 'invoiced']))->getContent();
        $this->assertMatchesRegularExpression('/<option value="invoiced"\s+selected/', $filtered);
        foreach (OneTimeFeeStatus::cases() as $status) {
            $this->assertStringContainsString($status->label(), $filtered);
        }

        // A billed fee can neither be changed nor deleted, an open one can be deleted
        $this->actingAs($this->admin())->delete(route('one-time-fees.destroy', $billed))->assertSessionHas('error');
        $this->assertDatabaseHas('one_time_fees', ['id' => $billed->id]);
        $this->actingAs($this->admin())->delete(route('one-time-fees.destroy', $open))->assertSessionHas('success');
        $this->assertDatabaseMissing('one_time_fees', ['id' => $open->id]);
    }

    // ---- SEPA exports ---------------------------------------------------------------------------------

    private function export(): SepaExport
    {
        $this->sepaPayment($this->member($this->feeStructure($this->department())));
        $run = $this->billingRun(['status' => 'confirmed']);
        app(BillingService::class)->execute($run);

        return app(SepaXmlService::class)->generateSepaXml($run->fresh());
    }

    public function test_the_export_page_offers_the_actions_of_its_status_and_shows_the_transaction_status(): void
    {
        $export = $this->export();
        $admin = $this->admin();
        $status = route('sepa-exports.update-status', $export);

        $response = $this->actingAs($admin)->get(route('sepa-exports.show', $export))->assertOk();
        $response->assertSee('value="submitted"', false)
            ->assertDontSee('value="processed"', false)
            ->assertSee('Erstellt')
            ->assertSee('Ausstehend');
        $response->assertSee($status, false);

        $export->update(['status' => SepaExportStatus::Submitted]);
        $this->actingAs($admin)->get(route('sepa-exports.show', $export))
            ->assertSee('value="processed"', false)
            ->assertSee('value="rejected"', false)
            ->assertDontSee('value="submitted"', false)
            ->assertSee('Eingereicht');

        $export->update(['status' => SepaExportStatus::Processed]);
        $this->actingAs($admin)->get(route('sepa-exports.show', $export))
            ->assertDontSee('value="processed"', false)
            ->assertDontSee('value="rejected"', false)
            ->assertSee('Verarbeitet');

        $this->actingAs($admin)->get(route('sepa-exports.index'))->assertOk()->assertSee('Verarbeitet');
    }

    public function test_the_transaction_status_and_sequence_type_are_labelled(): void
    {
        $export = $this->export();

        $this->actingAs($this->admin())->get(route('sepa-exports.show', $export))
            ->assertOk()
            ->assertSee('Erstlastschrift')
            ->assertSee('Ausstehend');

        $this->actingAs($this->admin())->patch(route('sepa-exports.update-status', $export), ['status' => 'submitted'])->assertRedirect();
        $this->actingAs($this->admin())->patch(route('sepa-exports.update-status', $export), ['status' => 'processed'])->assertRedirect();

        $this->actingAs($this->admin())->get(route('sepa-exports.show', $export))->assertSee('Erfolgreich');
    }

    public function test_an_unknown_status_is_refused_instead_of_crashing(): void
    {
        $export = $this->export();

        $this->actingAs($this->admin())->patch(route('sepa-exports.update-status', $export), ['status' => 'banana'])
            ->assertSessionHas('error');

        $this->assertSame(SepaExportStatus::Created, $export->fresh()->status);
    }
}
