<?php

namespace Tests\Feature\Billing;

use App\Models\Invoice;
use App\Services\BillingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\Concerns\CreatesBillingData;
use Tests\TestCase;

class DeletedMemberHistoryTest extends TestCase
{
    use CreatesBillingData;
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seedBaseData();
    }

    private function executedRunWithOneInvoice(): array
    {
        $member = $this->member($this->feeStructure($this->department()), ['first_name' => 'Erika', 'last_name' => 'Muster']);
        $this->sepaPayment($member);
        $run = $this->billingRun(['status' => 'confirmed']);
        (new BillingService)->execute($run);

        return [$member, $run->fresh(), Invoice::first()];
    }

    public function test_history_pages_still_show_a_soft_deleted_member(): void
    {
        [$member, $run, $invoice] = $this->executedRunWithOneInvoice();
        $member->delete();
        $user = $this->userWithRole('board');

        $this->actingAs($user)->get(route('billing-runs.show', $run))->assertOk()->assertSee('Erika Muster');
        $this->actingAs($user)->get(route('billing-runs.invoices', $run))->assertOk()->assertSee('Erika Muster');
        $this->actingAs($user)->get(route('billing-runs.invoice-detail', [$run, $invoice]))->assertOk();
        $this->assertSame($member->id, $invoice->fresh()->member->id);
    }

    public function test_history_pages_survive_a_member_that_no_longer_exists(): void
    {
        [, $run, $invoice] = $this->executedRunWithOneInvoice();

        // Simulates data that lost its member, e.g. after a manual delete in the database.
        // SQLite: the check is deferred, so the broken reference is never committed (the test transaction is rolled back).
        // MySQL/MariaDB: foreign key checks are switched off for this test and on again afterwards.
        $mysql = DB::getDriverName() !== 'sqlite';
        DB::statement($mysql ? 'SET FOREIGN_KEY_CHECKS = 0' : 'PRAGMA defer_foreign_keys = ON');

        try {
            DB::table('invoices')->update(['member_id' => 999999]);
            $user = $this->userWithRole('board');

            $this->actingAs($user)->get(route('billing-runs.show', $run))->assertOk()->assertSee('Gelöschtes Mitglied');
            $this->actingAs($user)->get(route('billing-runs.invoices', $run))->assertOk()->assertSee('Gelöschtes Mitglied');
            $this->actingAs($user)->get(route('billing-runs.invoice-detail', [$run, $invoice]))->assertOk();
        } finally {
            if ($mysql) {
                DB::statement('SET FOREIGN_KEY_CHECKS = 1');
            }
        }
    }
}
